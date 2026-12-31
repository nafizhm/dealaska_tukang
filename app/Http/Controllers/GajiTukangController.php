<?php

namespace App\Http\Controllers;

use App\HtmlToPdf;
use App\Http\Middleware\RecordActivity;
use App\Models\Tukang;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GajiTukangController extends Controller
{
    private const ATTENDANCE_PATTERN = '/\A(?:M|H|R|I|S|A|L|PL|0\.5|½|(?:[01][0-9]|2[0-3]):[0-5][0-9])\z/iu';

    public function __construct(private HtmlToPdf $htmlToPdf) {}

    public function index(Request $request): View
    {
        $validated = $request->validate(['minggu' => ['nullable', 'date_format:Y-m-d']]);
        $start = CarbonImmutable::parse($validated['minggu'] ?? today())->startOfWeek(CarbonInterface::MONDAY);
        $week = DB::table('tukang_payroll_weeks')->where('mulai', $start->toDateString())->first();
        $rows = $this->rowsForWeek($week);

        return view('tukang.gaji', compact('start', 'week', 'rows'));
    }

    public function recap(Request $request): Response
    {
        $validated = $request->validate(['minggu' => ['nullable', 'date_format:Y-m-d']]);
        $start = CarbonImmutable::parse($validated['minggu'] ?? today())->startOfWeek(CarbonInterface::MONDAY);
        $week = DB::table('tukang_payroll_weeks')->where('mulai', $start->toDateString())->first();
        $rows = $this->rowsForWeek($week);
        $html = view('tukang.gaji-recap', compact('start', 'week', 'rows'))->render();
        $pdf = $this->htmlToPdf->render($html, [39, 16, 16, 16, 16, 16, 16, 16, 20, 34, 34, 38]);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="rekap-gaji-tukang-'.$start->format('Ymd').'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** @return Collection<int, array{worker: Tukang, days: list<string>, rate: int, bonus: int, attendance: float, total: float}> */
    private function rowsForWeek(?object $week): Collection
    {
        $entries = $week
            ? DB::table('tukang_payroll_entries')->where('week_id', $week->id)->get()->keyBy('tukang_id')
            : collect();
        $workers = Tukang::where('jenis', 'harian')->where(function ($query) use ($entries): void {
            $query->where('status', 'aktif')->orWhereIn('id', $entries->keys());
        })->orderBy('name')->orderBy('id')->get();

        return $workers->map(function (Tukang $worker) use ($entries): array {
            $entry = $entries->get($worker->id);
            $days = array_pad(json_decode($entry->hari ?? '[]', true, flags: JSON_THROW_ON_ERROR), 7, '');
            $rate = (int) (($entry->gaji_per_hari ?? 0) ?: $worker->gaji_per_hari);
            $bonus = (int) ($entry->tambahan_gaji ?? 0);
            $attendance = Tukang::attendanceHalfDays($days) / 2;

            return [
                'worker' => $worker,
                'days' => $days,
                'rate' => $rate,
                'bonus' => $bonus,
                'attendance' => $attendance,
                'total' => Tukang::weeklyWageCents($days, $rate, $bonus) / 100,
            ];
        });
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'mulai' => ['required', 'date_format:Y-m-d'],
            'versi' => ['required', 'integer', 'min:0'],
            'rows' => ['required', 'array', 'list', 'min:1', 'max:1000'],
            'rows.*.id' => ['required', 'integer', 'distinct', 'exists:tukangs,id'],
            'rows.*.hari' => ['required', 'array', 'list', 'between:6,7'],
            'rows.*.hari.*' => ['nullable', 'string', 'regex:'.self::ATTENDANCE_PATTERN],
            'rows.*.tambahan_gaji' => ['required', 'integer', 'between:0,1000000000'],
        ], [
            'rows.*.hari.*.regex' => 'Gunakan jam HH:MM atau salah satu kode absensi yang tersedia.',
            'rows.*.tambahan_gaji.between' => 'Tambahan gaji harus antara Rp 0 dan Rp 1.000.000.000.',
        ]);

        $start = CarbonImmutable::parse($data['mulai']);
        if (! $start->isMonday()) {
            throw ValidationException::withMessages(['mulai' => 'Pekan absensi harus dimulai pada hari Senin.']);
        }

        DB::transaction(function () use ($data): void {
            $weeks = DB::table('tukang_payroll_weeks');
            $weeks->insertOrIgnore(['mulai' => $data['mulai'], 'versi' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $week = $weeks->where('mulai', $data['mulai'])->lockForUpdate()->first();
            if ((int) $week->versi !== (int) $data['versi']) {
                throw ValidationException::withMessages(['versi' => 'Rekap ini sudah diubah. Muat ulang halaman untuk melihat perubahan terbaru.']);
            }

            $workers = Tukang::whereIn('id', array_column($data['rows'], 'id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $saved = DB::table('tukang_payroll_entries')->where('week_id', $week->id)->get()->keyBy('tukang_id');
            $entries = [];
            foreach ($data['rows'] as $row) {
                $worker = $workers->get($row['id']);
                $record = $saved->get($row['id']);
                if ($worker && $worker->jenis !== 'harian') {
                    throw ValidationException::withMessages(['rows' => 'Absensi gaji hanya menerima tukang Harian. Muat ulang daftar tukang.']);
                }
                if (! $worker || ($worker->status !== 'aktif' && ! $record)) {
                    throw ValidationException::withMessages(['rows' => 'Daftar tukang sudah berubah. Muat ulang halaman sebelum menyimpan.']);
                }

                $days = array_map(function (?string $value): string {
                    $day = strtoupper($value ?? '');

                    return match ($day) {
                        'H' => 'M',
                        '½' => '0.5',
                        default => $day,
                    };
                }, $row['hari']);
                if (count($days) === 6) {
                    $days[] = json_decode($record->hari ?? '[]', true, flags: JSON_THROW_ON_ERROR)[6] ?? '';
                }
                $bonus = (int) $row['tambahan_gaji'];
                if (! $record && $bonus === 0 && $days === array_fill(0, 7, '')) {
                    continue;
                }

                $rate = (int) (($record->gaji_per_hari ?? 0) ?: $worker->gaji_per_hari);
                if ($rate === 0 && Tukang::attendanceHalfDays($days) > 0) {
                    throw ValidationException::withMessages(['rows' => 'Isi gaji per hari untuk '.$worker->name.' di Data Tukang sebelum menyimpan.']);
                }

                $previous = (array) $record;
                if ($record) {
                    $previous['total_gaji'] = Tukang::weeklyWageCents(json_decode($record->hari, true), $record->gaji_per_hari, $record->tambahan_gaji) / 100;
                }
                $entry = [
                    'week_id' => $week->id,
                    'tukang_id' => $worker->id,
                    'hari' => json_encode($days, JSON_THROW_ON_ERROR),
                    'gaji_per_hari' => $rate,
                    'tambahan_gaji' => $bonus,
                ];
                $entries[] = $entry;
                request()->attributes->get(RecordActivity::class)?->compare(
                    "Tukang #{$worker->id} {$worker->name} (Senin–Minggu)", $previous,
                    $entry + ['total_gaji' => Tukang::weeklyWageCents($days, $rate, $bonus) / 100]
                );
            }

            if ($entries) {
                DB::table('tukang_payroll_entries')->upsert($entries, ['week_id', 'tukang_id'], ['hari', 'gaji_per_hari', 'tambahan_gaji']);
            }
            $weeks->where('id', $week->id)->increment('versi', 1, ['updated_at' => now()]);
        });

        return response()->json(['message' => 'Rekap gaji pekan berhasil disimpan.']);
    }
}
