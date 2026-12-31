<?php

namespace App\Http\Controllers;

use App\HtmlToPdf;
use App\Http\Requests\SaveProyekPaymentRequest;
use App\Models\Proyek;
use App\Models\ProyekPayment;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProyekPaymentController extends Controller
{
    public function __construct(private HtmlToPdf $htmlToPdf) {}

    public function shareReceipt(Request $request, Proyek $proyek, ProyekPayment $payment): JsonResponse
    {
        abort_unless($payment->proyek_id === $proyek->id, 404);
        $request->validate(['week' => ['nullable', 'date_format:Y-m-d']]);
        $proyek->loadMissing(['tukang', 'jenisPekerjaan', 'lokasi', 'kavling']);
        $rawPhone = trim($proyek->tukang?->phone ?? '');
        $phone = preg_replace('/\D/', '', $rawPhone);
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        } elseif (str_starts_with($phone, '8')) {
            $phone = '62'.$phone;
        }
        if (! preg_match('/\A[+\d() .-]+\z/', $rawPhone) || ! preg_match('/\A[1-9]\d{7,14}\z/', $phone)) {
            throw ValidationException::withMessages(['phone' => 'Nomor telepon tukang belum diisi atau tidak valid. Perbarui nomor di Data Tukang.']);
        }
        $receipt = $this->htmlToPdf->render(view('proyek.receipt', [
            'project' => $proyek, 'payment' => $payment, 'summary' => $proyek->paymentSummary(),
        ])->render(), [55, 135], 'P');
        $recap = $this->renderRecap($request, $proyek);
        $token = (string) Str::uuid();
        $directory = 'payment-shares/'.$token;
        $disk = Storage::disk('local');
        try {
            if (! $disk->put($directory.'/kwitansi.pdf', $receipt) || ! $disk->put($directory.'/rekap.pdf', $recap)) {
                throw new RuntimeException('Lampiran pembayaran gagal disimpan. Silakan coba lagi.');
            }
        } catch (Throwable $exception) {
            $disk->deleteDirectory($directory);
            throw $exception;
        }
        $expiresAt = now()->addDays(7);
        $receiptUrl = URL::temporarySignedRoute('payments.shared-document', $expiresAt, ['token' => $token, 'document' => 'kwitansi']);
        $recapUrl = URL::temporarySignedRoute('payments.shared-document', $expiresAt, ['token' => $token, 'document' => 'rekap']);
        $amount = 'Rp '.number_format($payment->cashAmountCents() / 100, 2, ',', '.');
        $message = "Kwitansi KWT-{$payment->id}\nTanggal: {$payment->tanggal->format('d/m/Y')}\nTukang: {$proyek->displayTukangName()}\nPekerjaan: {$proyek->jenisPekerjaan->name}\nNominal: {$amount}\n\nLampiran kwitansi:\n{$receiptUrl}\n\nRekap pembayaran:\n{$recapUrl}\n\nTautan berlaku 7 hari.";

        return response()->json([
            'receipt_url' => $receiptUrl,
            'recap_url' => $recapUrl,
            'whatsapp_url' => 'https://wa.me/'.$phone.'?'.http_build_query(['text' => $message], encoding_type: PHP_QUERY_RFC3986),
        ]);
    }

    public function sharedDocument(string $token, string $document): StreamedResponse
    {
        $disk = Storage::disk('local');
        $path = 'payment-shares/'.$token.'/'.$document.'.pdf';
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, $document.'.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function receipt(Request $request, Proyek $proyek, ProyekPayment $payment): Response
    {
        abort_unless($payment->proyek_id === $proyek->id, 404);
        $proyek->loadMissing(['tukang', 'jenisPekerjaan', 'lokasi', 'kavling']);
        $data = ['project' => $proyek, 'payment' => $payment, 'summary' => $proyek->paymentSummary()];
        if ($request->routeIs('payments.receipt.pdf')) {
            $pdf = $this->htmlToPdf->render(view('proyek.receipt', $data)->render(), [55, 135], 'P');

            return response($pdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="kwitansi-'.$payment->id.'.pdf"',
                'Cache-Control' => 'private, no-store',
            ]);
        }

        return response()->view('proyek.receipt', $data)->header('Cache-Control', 'private, no-store');
    }

    public function printReceipt(Request $request, Proyek $proyek, ProyekPayment $payment): RedirectResponse
    {
        abort_unless($payment->proyek_id === $proyek->id, 404);

        $printerPort = strtoupper(trim((string) config('services.receipt_printer.port')));
        $detailUrl = route('proyek.detail', array_filter([
            'proyek' => $proyek,
            'week' => $request->validate(['week' => ['nullable', 'date_format:Y-m-d']])['week'] ?? null,
        ]));

        if (! preg_match('/\ACOM[1-9][0-9]*\z/', $printerPort)) {
            return redirect()->to($detailUrl)->withErrors(['printer' => 'Port COM printer struk belum dikonfigurasi.']);
        }

        $printScript = <<<'POWERSHELL'
            $ErrorActionPreference = 'Stop'
            $printer = [System.IO.Ports.SerialPort]::new($env:DEALASKA_RECEIPT_PORT, 9600, [System.IO.Ports.Parity]::None, 8, [System.IO.Ports.StopBits]::One)
            $printer.WriteTimeout = 5000
            try {
                $bytes = [Convert]::FromBase64String($env:DEALASKA_RECEIPT_BYTES)
                $printer.Open()
                $printer.Write($bytes, 0, $bytes.Length)
                $deadline = [DateTime]::UtcNow.AddSeconds(4)
                while ($printer.BytesToWrite -gt 0 -and [DateTime]::UtcNow -lt $deadline) {
                    Start-Sleep -Milliseconds 100
                }
                if ($printer.BytesToWrite -gt 0) {
                    throw 'Receipt data did not drain before the deadline.'
                }
                Start-Sleep -Milliseconds 750
            } finally {
                $printer.Dispose()
            }
            POWERSHELL;

        $encodedScript = base64_encode(mb_convert_encoding($printScript, 'UTF-16LE', 'UTF-8'));
        $windowsPath = rtrim(getenv('SystemRoot') ?: (getenv('windir') ?: 'C:\\Windows'), '\\/');

        try {
            $result = Process::timeout(12)->env([
                'SystemRoot' => $windowsPath,
                'windir' => $windowsPath,
                'SystemDrive' => substr($windowsPath, 0, 2),
                'DEALASKA_RECEIPT_PORT' => $printerPort,
                'DEALASKA_RECEIPT_BYTES' => base64_encode($this->receiptBytes($proyek, $payment)),
            ])->run([$windowsPath.'\\System32\\WindowsPowerShell\\v1.0\\powershell.exe', '-NoLogo', '-NoProfile', '-NonInteractive', '-EncodedCommand', $encodedScript]);
            $printed = $result->successful();
            if (! $printed) {
                $error = $result->errorOutput();
                if (str_contains($error, "\0")) {
                    $error = mb_convert_encoding($error, 'UTF-8', 'UTF-16LE');
                }
                Log::warning('Receipt printer command failed.', ['port' => $printerPort, 'exit_code' => $result->exitCode(), 'error' => Str::limit(trim($error), 1500)]);
            }
        } catch (RuntimeException $exception) {
            Log::warning('Receipt printer process failed to run.', ['port' => $printerPort, 'error' => Str::limit($exception->getMessage(), 500)]);
            $printed = false;
        }

        if (! $printed) {
            return redirect()->to($detailUrl)->withErrors(['printer' => "Pengiriman ke printer {$printerPort} gagal atau belum terkonfirmasi. Periksa hasil cetak dan koneksi Bluetooth sebelum mencoba lagi."]);
        }

        return redirect()->to($detailUrl)->with('status', "Struk transaksi #{$payment->id} sudah dikirim ke printer {$printerPort}.");
    }

    private function receiptBytes(Proyek $project, ProyekPayment $payment): string
    {
        $project->loadMissing(['tukang', 'jenisPekerjaan', 'lokasi', 'kavling']);
        $rupiah = fn (int $cents): string => 'Rp '.number_format($cents / 100, 2, ',', '.');
        $kind = match ($payment->jenis) {
            'kasbon' => 'Kasbon',
            'retensi' => 'Pencairan retensi',
            default => 'Pembayaran proyek',
        };
        $separator = str_repeat('-', 32);
        $lines = [
            '        DEALASKA TUKANG',
            '           STRUK PROYEK',
            $separator,
            "Transaksi #{$payment->id}",
            'Tanggal: '.$payment->tanggal->format('d/m/Y'),
            'Jenis: '.$kind,
            'Tukang: '.$project->displayTukangName(),
            'Pekerjaan: '.$project->jenisPekerjaan->name,
        ];

        if ($project->lokasi || $project->kavling) {
            $lines[] = 'Lokasi: '.trim(($project->lokasi?->nama_kavling ?? '').' '.($project->kavling?->kode_kavling ?? ''));
        }

        $lines = [...$lines,
            $separator,
            'Nominal: '.$rupiah(ProyekPayment::toCents($payment->jumlah)),
            'Diterima: '.$rupiah($payment->cashAmountCents()),
        ];

        if (filled($payment->keterangan)) {
            $lines[] = 'Catatan: '.$payment->keterangan;
        }

        $summary = $project->paymentSummary();
        $lines = [...$lines,
            $separator,
            'RINGKASAN PROYEK',
            'Nilai proyek: '.$rupiah($summary['value']),
            'Sudah diambil: '.$rupiah($summary['total']),
            'Sisa proyek: '.$rupiah($summary['remaining']),
        ];

        $printable = array_map(function (string $line): string {
            $clean = preg_replace('/[^\x20-\x7E]/', ' ', Str::ascii($line));

            return wordwrap($clean, 32, "\r\n", true);
        }, [...$lines, $separator]);

        return "\x1b@".implode("\r\n", $printable)."\r\n\r\n\r\n\r\n";
    }

    private function nextSaturday(): CarbonImmutable
    {
        $today = CarbonImmutable::today();

        return $today->addDays((6 - $today->dayOfWeek + 7) % 7);
    }

    public function detail(Request $request, Proyek $proyek): View
    {
        $request->validate(['week' => ['nullable', 'date_format:Y-m-d'], 'edit' => ['nullable', 'integer']]);
        $proyek->load(['jenisPekerjaan', 'tukang', 'lokasi', 'kavling']);
        $transactions = $proyek->payments()->with('user')->orderBy('tanggal')->orderBy('id')->get();
        $kasbonRequests = $proyek->kasbonRequests()
            ->where('status', '!=', 'disetujui')
            ->with('user')
            ->latest('id')
            ->get();
        $editing = $request->filled('edit') ? $proyek->payments()->where('jenis', '!=', 'kasbon')->findOrFail($request->integer('edit')) : null;
        $weekEnd = $this->paymentWeekEnd($request);

        return view('proyek.detail', ['project' => $proyek, 'summary' => $proyek->paymentSummary(), 'transactions' => $transactions, 'kasbonRequests' => $kasbonRequests, 'editing' => $editing, 'weekEnd' => $weekEnd, 'defaultDate' => $this->nextSaturday()->toDateString()]);
    }

    public function recap(Request $request, Proyek $proyek): Response
    {
        return response($this->renderRecap($request, $proyek), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="rekap-pembayaran-proyek-'.$proyek->id.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function renderRecap(Request $request, Proyek $proyek): string
    {
        $request->validate(['week' => ['nullable', 'date_format:Y-m-d']]);
        $proyek->load(['jenisPekerjaan', 'tukang', 'lokasi', 'kavling']);
        $transactions = $proyek->payments()->orderBy('tanggal')->orderBy('id')->get();
        $weekEnd = $this->paymentWeekEnd($request);
        $weekStart = $weekEnd->subDays(6);
        $weekTotal = $transactions->sum(fn (ProyekPayment $transaction): int => $transaction->tanggal->betweenIncluded($weekStart, $weekEnd)
            ? $transaction->cashAmountCents()
            : 0);

        $html = view('proyek.payment-recap', [
            'project' => $proyek,
            'summary' => $proyek->paymentSummary(),
            'transactions' => $transactions,
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'weekTotal' => $weekTotal,
        ])->render();

        return $this->htmlToPdf->render($html, [26, 35, 43, 43, 43], 'P');
    }

    private function paymentWeekEnd(Request $request): CarbonImmutable
    {
        $date = $request->filled('week') ? CarbonImmutable::parse($request->string('week')->toString()) : $this->nextSaturday();

        return $date->addDays((6 - $date->dayOfWeek + 7) % 7);
    }

    public function requestKasbon(Request $request, Proyek $proyek): RedirectResponse
    {
        $attributes = $request->validateWithBag('kasbon', [
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jumlah' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [], ['tanggal' => 'Tanggal', 'jumlah' => 'Nominal kasbon', 'catatan' => 'Keterangan']);

        $proyek->kasbonRequests()->create($attributes + ['user_id' => $request->user()->id, 'status' => 'menunggu']);

        return redirect()->route('proyek.detail', $proyek)->with('status', 'Pengajuan kasbon dikirim dan menunggu persetujuan admin.');
    }

    public function reviewKasbon(Request $request, Proyek $proyek, int $kasbonRequest): RedirectResponse
    {
        $attributes = $request->validate(['status' => ['required', 'in:disetujui,ditolak']]);

        DB::transaction(function () use ($request, $proyek, $kasbonRequest, $attributes): void {
            $project = Proyek::whereKey($proyek->id)->lockForUpdate()->firstOrFail();
            $submission = $project->kasbonRequests()->whereKey($kasbonRequest)->lockForUpdate()->firstOrFail();
            if ($submission->status !== 'menunggu') {
                throw ValidationException::withMessages(['status' => 'Pengajuan kasbon sudah ditinjau.']);
            }

            $approved = $attributes['status'] === 'disetujui';
            if ($approved) {
                $project->payments()->create([
                    'jenis' => 'kasbon',
                    'tanggal' => $submission->tanggal,
                    'jumlah' => $submission->jumlah,
                    'keterangan' => $submission->catatan,
                    'user_id' => $request->user()->id,
                ]);
                $project->validatePaymentBalance();
                $project->syncPaymentPercentage();
            }

            $submission->update([
                'status' => $attributes['status'],
                'jumlah_disetujui' => $approved ? $submission->jumlah : null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        });

        return redirect()->route('proyek.detail', $proyek)->with('status', 'Pengajuan kasbon '.$attributes['status'].'.');
    }

    public function kasbon(Request $request): View
    {
        $request->validate(['search' => ['nullable', 'string', 'max:200'], 'proyek' => ['nullable', 'integer', 'exists:proyeks,id'], 'edit' => ['nullable', 'integer']]);
        $search = trim($request->string('search')->toString());
        $transactions = ProyekPayment::with(['proyek.jenisPekerjaan', 'proyek.tukang', 'proyek.lokasi', 'proyek.kavling'])
            ->where('jenis', 'kasbon')
            ->when($request->filled('proyek'), fn ($query) => $query->where('proyek_id', $request->integer('proyek')))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('keterangan', 'like', '%'.$search.'%')
                        ->orWhereHas('proyek.tukang', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
                        ->orWhereHas('proyek', fn ($query) => $query->where('tukang_lain', 'like', '%'.$search.'%'))
                        ->orWhereHas('proyek.jenisPekerjaan', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
                        ->orWhereHas('proyek.kavling', fn ($query) => $query->where('kode_kavling', 'like', '%'.$search.'%'));
                });
            })->orderByDesc('tanggal')->orderByDesc('id')->paginate(25)->appends($request->only('proyek', 'search'));
        $editing = $request->filled('edit') ? ProyekPayment::where('jenis', 'kasbon')->findOrFail($request->integer('edit')) : null;
        $projects = Proyek::with(['jenisPekerjaan', 'tukang', 'lokasi', 'kavling'])->latest('id')->get();

        return view('proyek.kasbon', compact('transactions', 'editing', 'projects', 'search'));
    }

    public function kasbonProof(ProyekPayment $payment): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($payment->jenis === 'kasbon' && $payment->bukti_path && $disk->exists($payment->bukti_path), 404);

        return $disk->response($payment->bukti_path, 'bukti-kasbon-'.$payment->id.'.'.pathinfo($payment->bukti_path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(SaveProyekPaymentRequest $request): JsonResponse|RedirectResponse
    {
        if ($request->validated('jenis') === 'kasbon') {
            abort_unless($request->user()->can('approve-kasbon'), 403);
        }

        $payment = $this->saveWithKasbonProof($request, function (?string $proofPath) use ($request): ProyekPayment {
            $project = Proyek::whereKey($request->integer('proyek_id'))->lockForUpdate()->firstOrFail();
            $attributes = $request->safe()->except(['bukti']);
            $this->validateRetentionRelease($project, $attributes['jenis']);
            $payment = $project->payments()->create($attributes + ['user_id' => $request->user()->id, 'bukti_path' => $proofPath]);
            $project->validatePaymentBalance();
            $project->syncPaymentPercentage();

            return $payment;
        });

        return $this->saved($request, $payment, 'Transaksi berhasil ditambahkan.', 201);
    }

    public function update(SaveProyekPaymentRequest $request, ProyekPayment $payment): JsonResponse|RedirectResponse
    {
        $oldProof = $this->saveWithKasbonProof($request, function (?string $proofPath) use ($request, $payment): ?string {
            $project = Proyek::whereKey($payment->proyek_id)->lockForUpdate()->firstOrFail();
            $record = $project->payments()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($request->integer('proyek_id') !== $project->id || $request->string('jenis')->toString() !== $record->jenis) {
                throw ValidationException::withMessages(['proyek_id' => 'Proyek dan jenis transaksi tidak dapat dipindahkan saat edit.']);
            }
            $this->validateRetentionRelease($project, $record->jenis);
            $attributes = $request->safe()->only(['tanggal', 'jumlah', 'keterangan']);
            $oldProof = $proofPath !== null ? $record->bukti_path : null;
            if ($proofPath !== null) {
                $attributes['bukti_path'] = $proofPath;
            }
            $record->update($attributes);
            $project->validatePaymentBalance();
            $project->syncPaymentPercentage();

            return $oldProof;
        });

        if ($oldProof !== null) {
            Storage::disk('local')->delete($oldProof);
        }

        return $this->saved($request, $payment, 'Transaksi berhasil diperbarui.');
    }

    public function destroy(Request $request, ProyekPayment $payment): JsonResponse|RedirectResponse
    {
        $proofPath = DB::transaction(function () use ($payment): ?string {
            $project = Proyek::whereKey($payment->proyek_id)->lockForUpdate()->firstOrFail();
            $record = $project->payments()->whereKey($payment->id)->firstOrFail();
            $record->delete();
            $project->validatePaymentBalance();
            $project->syncPaymentPercentage();

            return $record->bukti_path;
        });

        if ($proofPath !== null) {
            Storage::disk('local')->delete($proofPath);
        }

        return $this->saved($request, $payment, 'Transaksi berhasil dihapus.');
    }

    /**
     * @template TResult
     *
     * @param  \Closure(?string): TResult  $save
     * @return TResult
     */
    private function saveWithKasbonProof(SaveProyekPaymentRequest $request, \Closure $save): mixed
    {
        $proofPath = null;
        if ($request->validated('bukti') !== null) {
            $proofPath = $request->file('bukti')->store('kasbon-bukti', 'local');
            if ($proofPath === false) {
                throw ValidationException::withMessages(['bukti' => 'Bukti kasbon gagal disimpan. Coba unggah kembali.']);
            }
        }

        try {
            return DB::transaction(fn () => $save($proofPath));
        } catch (Throwable $exception) {
            if ($proofPath !== null) {
                Storage::disk('local')->delete($proofPath);
            }

            throw $exception;
        }
    }

    private function validateRetentionRelease(Proyek $project, string $kind): void
    {
        if ($kind === 'retensi' && (float) $project->pengerjaan_persen < 100) {
            throw ValidationException::withMessages(['jenis' => 'Retensi hanya dapat dicairkan setelah pengerjaan mencapai 100%.']);
        }
    }

    private function saved(Request $request, ProyekPayment $payment, string $message, int $status = 200): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'id' => $payment->id], $status);
        }
        $redirect = $payment->jenis === 'kasbon' ? redirect()->route('kasbon.index', ['proyek' => $payment->proyek_id]) : redirect()->route('proyek.detail', $payment->proyek_id);

        return $redirect->with('status', $message);
    }
}
