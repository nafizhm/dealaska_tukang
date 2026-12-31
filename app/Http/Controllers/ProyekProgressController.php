<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProyekProgressRequest;
use App\Models\Proyek;
use App\Models\ProyekDisbursementRequest;
use App\Models\ProyekProgress;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProyekProgressController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $search = mb_substr(trim($request->string('search')->toString()), 0, 200);

        return redirect()->route('proyek.index', $search === '' ? [] : ['search' => $search]);
    }

    public function show(Proyek $proyek): View
    {
        $proyek->load(['jenisPekerjaan', 'tukang', 'lokasi', 'kavling']);
        $updates = $proyek->progressUpdates()->with('user')->latest('id')->paginate(10)->withQueryString();
        $disbursementRequests = $proyek->disbursementRequests()->with(['user', 'reviewer'])->latest('id')->get();
        $payments = $proyek->payments()->latest('tanggal')->latest('id')
            ->simplePaginate(10, ['id', 'tanggal', 'jenis', 'jumlah', 'potongan_kasbon'], 'payments_page')
            ->withQueryString()->fragment('progress-payments');

        return view('proyek.progress-show', [
            'project' => $proyek,
            'updates' => $updates,
            'disbursementRequests' => $disbursementRequests,
            'payments' => $payments,
            'paymentSummary' => $proyek->paymentSummary(),
        ]);
    }

    public function uploadPhoto(Request $request, Proyek $proyek): JsonResponse
    {
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        abort_if((float) $proyek->pengerjaan_persen >= 100, 422, 'Pengerjaan sudah 100%.');
        $prefix = 'proyek-progress/'.$proyek->id.'/'.$request->user()->id.'/';
        $path = $request->file('photo')->store($prefix, 'local');
        abort_if($path === false, 500, 'Foto progres gagal disimpan.');

        return response()->json(['path' => Crypt::encryptString($path)], 201);
    }

    public function requestDisbursement(Request $request, Proyek $proyek): RedirectResponse
    {
        $attributes = $request->validate(['jumlah' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:9999999999999.99'], 'catatan' => ['nullable', 'string', 'max:1000']]);
        $proyek->disbursementRequests()->create($attributes + ['user_id' => $request->user()->id, 'status' => 'menunggu']);

        return redirect()->route('progress.show', $proyek)->with('status', 'Pengajuan pencairan berhasil dikirim.');
    }

    public function reviewDisbursement(Request $request, ProyekDisbursementRequest $requestRecord): RedirectResponse
    {
        abort_unless($requestRecord->jenis === 'pencairan', 404);
        $attributes = $request->validate(['status' => ['required', 'in:disetujui,ditolak'], 'jumlah_disetujui' => ['exclude_unless:status,disetujui', 'required', 'numeric', 'decimal:0,2', 'min:1', 'lte:'.$requestRecord->jumlah]]);
        $reviewed = ProyekDisbursementRequest::whereKey($requestRecord->id)->where('status', 'menunggu')->update([
            'status' => $attributes['status'],
            'jumlah_disetujui' => $attributes['jumlah_disetujui'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        if (! $reviewed) {
            throw ValidationException::withMessages(['status' => 'Pengajuan ini sudah ditinjau.']);
        }

        return redirect()->route('progress.show', $requestRecord->proyek_id)->with('status', 'Pengajuan pencairan berhasil diperbarui.');
    }

    public function store(StoreProyekProgressRequest $request, Proyek $proyek): JsonResponse|RedirectResponse
    {
        $paths = [];

        try {
            $update = DB::transaction(function () use ($request, $proyek, &$paths): ProyekProgress {
                $project = Proyek::whereKey($proyek->id)->lockForUpdate()->firstOrFail();
                $percentage = (float) $request->validated('pengerjaan_persen');

                if ((float) $project->pengerjaan_persen >= 100) {
                    throw ValidationException::withMessages(['pengerjaan_persen' => 'Pengerjaan sudah 100% dan tidak dapat diperbarui lagi.']);
                }

                if ($percentage < (float) $project->pengerjaan_persen) {
                    throw ValidationException::withMessages(['pengerjaan_persen' => 'Progres tidak boleh lebih kecil dari progres terakhir ('.(float) $project->pengerjaan_persen.'%).']);
                }

                $tokens = $request->validated('photo_paths') ?? [];
                $photos = $request->file('photos', []);
                if (count($tokens) + count($photos) > 10) {
                    throw ValidationException::withMessages(['photos' => 'Maksimal 10 foto dalam satu laporan.']);
                }

                $uploadedPaths = [];
                $prefix = 'proyek-progress/'.$project->id.'/'.$request->user()->id.'/';
                foreach ($tokens as $token) {
                    try {
                        $path = Crypt::decryptString($token);
                    } catch (DecryptException) {
                        throw ValidationException::withMessages(['photos' => 'Unggahan foto tidak valid.']);
                    }
                    if (! str_starts_with($path, $prefix) || ! Storage::disk('local')->exists($path)
                        || in_array($path, $uploadedPaths, true) || $project->progressUpdates()->whereJsonContains('photos', $path)->exists()) {
                        throw ValidationException::withMessages(['photos' => 'Foto tidak tersedia atau sudah terlampir.']);
                    }
                    $uploadedPaths[] = $path;
                }

                foreach ($photos as $photo) {
                    $path = $photo->store('proyek-progress/'.$project->id, 'local');
                    if ($path === false) {
                        throw new \RuntimeException('Foto progres gagal disimpan.');
                    }
                    $paths[] = $path;
                }

                $update = $project->progressUpdates()->create([
                    'user_id' => $request->user()->id,
                    'pengerjaan_persen' => $percentage,
                    'photos' => [...$uploadedPaths, ...$paths],
                ]);
                $project->update(['pengerjaan_persen' => $percentage]);
                $weekStart = CarbonImmutable::today()->startOfWeek(CarbonInterface::MONDAY)->toDateString();
                $proposalAmount = $project->progressProposalRupiah((string) $request->validated('pengerjaan_persen'));
                DB::table('proyek_weekly_pay_plans')->upsert([[
                    'proyek_id' => $project->id,
                    'mulai' => $weekStart,
                    'jumlah' => $proposalAmount,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]], ['proyek_id', 'mulai'], ['jumlah', 'updated_at']);

                return $update;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($paths);

            throw $exception;
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Progres pembangunan berhasil disimpan.', 'id' => $update->id, 'pengerjaan_persen' => $update->pengerjaan_persen], 201);
        }

        $destination = $request->boolean('from_project_detail') && $request->user()->can('access-admin')
            ? 'proyek.detail'
            : 'progress.show';

        return redirect()->route($destination, $proyek)->with('status', 'Progres pembangunan berhasil disimpan.');
    }

    public function photo(ProyekProgress $progress, int $index): StreamedResponse
    {
        $path = $progress->photos[$index] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
