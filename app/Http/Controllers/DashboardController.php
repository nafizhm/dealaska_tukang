<?php

namespace App\Http\Controllers;

use App\HtmlToPdf;
use App\Models\JenisPekerjaan;
use App\Models\Lokasi;
use App\Models\Proyek;
use App\Models\ProyekPayment;
use App\Models\Tukang;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    public function jobDetail(JenisPekerjaan $jenisPekerjaan): View
    {
        $projects = Proyek::with(['tukang', 'lokasi', 'kavling', 'payments'])
            ->where('jenis_pekerjaan_id', $jenisPekerjaan->id)
            ->where('pengerjaan_persen', '<', 100)
            ->orderBy('id')->get();
        $rows = $projects->map(fn (Proyek $project): array => [
            'project' => $project,
            'summary' => $project->paymentSummary($project->payments),
        ]);

        return view('dashboard-job-detail', compact('jenisPekerjaan', 'rows'));
    }

    public function units(Request $request): View
    {
        $locations = Lokasi::orderBy('urutan')->orderBy('id')->get(['id', 'nama_kavling', 'nama_singkat']);
        $locationId = $request->integer('lokasi');
        $projects = Proyek::with(['jenisPekerjaan:id,name', 'tukang:id,name', 'lokasi', 'kavling', 'payments'])
            ->whereNotNull('kavling_id')->where('pengerjaan_persen', '<', 100)
            ->when($locationId, fn ($query) => $query->where('lokasi_id', $locationId))
            ->orderBy('kavling_id')->orderBy('id')->get();
        $units = $projects->groupBy('kavling_id')->map(fn ($projects) => $projects->map(fn (Proyek $project): array => [
            'project' => $project,
            'summary' => $project->paymentSummary($project->payments),
        ]));

        return view('dashboard-units', compact('locations', 'locationId', 'units'));
    }

    public function __invoke(Request $request): View|RedirectResponse
    {
        if (! $request->user()->can('access-admin')) {
            return redirect()->route('progress.index');
        }

        $weekStart = CarbonImmutable::today()->startOfWeek(CarbonInterface::MONDAY);
        $weekEnd = $weekStart->addDays(6);
        $statistics = [
            'projects' => 0,
            'in_progress' => 0,
            'contract_value' => 0,
            'contract_paid' => 0,
            'contract_remaining' => 0,
            'retention_remaining' => 0,
        ];

        $jobGroups = collect();
        $unitGroups = collect();
        $locations = Lokasi::orderBy('urutan')->orderBy('id')->get(['id', 'nama_kavling', 'nama_singkat']);
        $projects = Proyek::with(['payments:id,proyek_id,jenis,jumlah,potongan_kasbon', 'jenisPekerjaan:id,name', 'tukang:id,name', 'lokasi', 'kavling'])
            ->lazyById(250);
        foreach ($projects as $project) {
            $summary = $project->paymentSummary($project->payments);
            $statistics['projects']++;
            $statistics['retention_remaining'] += $summary['retention_remaining'];

            if ((float) $project->pengerjaan_persen < 100) {
                $jobGroups->getOrPut($project->jenis_pekerjaan_id, fn () => collect())->push([
                    'project' => $project->unsetRelation('payments'),
                    'value' => $summary['value'],
                    'remaining' => $summary['remaining'],
                ]);
                $statistics['in_progress']++;
                $statistics['contract_value'] += $summary['value'];
                $statistics['contract_paid'] += $summary['total'];
                $statistics['contract_remaining'] += $summary['remaining'];

                if ($project->kavling_id !== null) {
                    $unitGroups->getOrPut($project->kavling_id ?: 'tanpa-unit', fn () => collect())->push([
                        'project' => $project->unsetRelation('payments'),
                        'summary' => $summary,
                    ]);
                }
            }
        }

        $statistics['daily_workers'] = Tukang::where('jenis', 'harian')->where('status', 'aktif')->count();
        $unitsInProgress = $unitGroups->count();
        $weekly = $this->weeklyPayments($weekStart);
        $payrollWeek = $weekly['payrollWeek'];
        $dailyWorkers = $weekly['dailyWorkers'];
        $statistics['daily_wages'] = $weekly['dailyTotal'];

        $statistics['weekly_contracts'] = ProyekPayment::where('jenis', 'pembayaran')
            ->whereBetween('tanggal', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->lazyById(250, 'id')
            ->sum(fn (ProyekPayment $payment): int => $payment->cashAmountCents());
        $statistics['weekly_plans'] = $weekly['requestedTotal'];
        $statistics['weekly_approved'] = $weekly['approvedTotal'];
        $statistics['weekly_total'] = $weekly['total'];

        $jobGroups = $jobGroups->map(function ($rows) use ($locations) {
            $rows->locationCounts = $locations->mapWithKeys(fn (Lokasi $location): array => [
                $location->id => $rows->where('project.lokasi_id', $location->id)->count(),
            ]);

            return $rows;
        });

        return view('dashboard', compact('statistics', 'unitsInProgress', 'weekStart', 'weekEnd', 'payrollWeek', 'jobGroups', 'dailyWorkers', 'locations', 'unitGroups'));
    }

    /** @return array{payrollWeek: ?object, dailyWorkers: Collection, plans: Collection, dailyTotal: int, requestedTotal: int, approvedTotal: int, total: int} */
    private function weeklyPayments(CarbonImmutable $weekStart): array
    {
        $payrollWeek = DB::table('tukang_payroll_weeks')->where('mulai', $weekStart->toDateString())->first();
        $entries = $payrollWeek
            ? DB::table('tukang_payroll_entries')->where('week_id', $payrollWeek->id)->get()->keyBy('tukang_id')
            : collect();
        $dailyWorkers = Tukang::where(fn ($query) => $query->where('jenis', 'harian')->where('status', 'aktif'))
            ->orWhereIn('id', $entries->keys())->orderBy('name')->get(['id', 'name', 'gaji_per_hari'])
            ->map(function (Tukang $worker) use ($entries): array {
                $entry = $entries->get($worker->id);
                $days = array_pad(json_decode($entry->hari ?? '[]', true, flags: JSON_THROW_ON_ERROR), 7, '');
                $rate = $entry->gaji_per_hari ?? $worker->gaji_per_hari;
                $bonus = $entry->tambahan_gaji ?? 0;

                return [
                    'worker' => $worker, 'days' => $days, 'rate' => $rate, 'bonus' => $bonus,
                    'attendance' => Tukang::attendanceHalfDays($days) / 2,
                    'wages' => Tukang::weeklyWageCents($days, $rate, $bonus),
                ];
            });
        $plans = DB::table('proyek_weekly_pay_plans')
            ->where('mulai', $weekStart->toDateString())
            ->where('jumlah', '>', 0)
            ->orderBy('proyek_id')
            ->get(['proyek_id', 'jumlah', 'jumlah_disetujui'])
            ->keyBy('proyek_id');
        $dailyTotal = $dailyWorkers->sum('wages');
        $requestedTotal = $plans->sum('jumlah') * 100;
        $approvedTotal = $plans->sum(fn (object $plan): int => $this->approvedAmount($plan)) * 100;
        $total = $dailyTotal + $approvedTotal;

        return compact('payrollWeek', 'dailyWorkers', 'plans', 'dailyTotal', 'requestedTotal', 'approvedTotal', 'total');
    }

    private function approvedAmount(?object $plan): int
    {
        return (int) ($plan?->jumlah_disetujui ?? $plan?->jumlah ?? 0);
    }

    public function payments(Request $request, HtmlToPdf $renderer): View|Response
    {
        $weekStart = CarbonImmutable::today()->startOfWeek(CarbonInterface::MONDAY);
        $weekEnd = $weekStart->addDays(6);
        $weekly = $this->weeklyPayments($weekStart);
        $plans = $weekly['plans'];
        $contracts = Proyek::with(['jenisPekerjaan:id,name', 'tukang:id,name', 'lokasi:id,nama_kavling', 'kavling:id,kode_kavling'])
            ->whereKey($plans->keys())->orderBy('id')->get()
            ->map(fn (Proyek $project): array => [
                'project' => $project,
                'automatic' => $plans[$project->id]->jumlah_disetujui === null,
                'amount' => $this->approvedAmount($plans[$project->id]) * 100,
            ]);
        $pdf = $request->routeIs('dashboard.payments.pdf');
        $data = $weekly + compact('weekStart', 'weekEnd', 'contracts', 'pdf');
        if ($pdf) {
            $html = view('dashboard-payments-table', $data)->render();

            return response($renderer->render($html, [50, 55, 70, 57, 45]), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="pembayaran-pekan-'.$weekStart->format('Ymd').'.pdf"',
                'Cache-Control' => 'private, no-store',
            ]);
        }

        return view('dashboard-payments', $data);
    }

    public function projects(Request $request, HtmlToPdf $renderer): View|Response
    {
        $request->validate([
            'jenis_pekerjaan_id' => ['nullable', 'integer', 'exists:jenis_pekerjaans,id'],
            'tukang' => ['nullable', 'string', 'max:100'],
            'rencana' => ['nullable', 'boolean'],
        ]);
        $weekStart = CarbonImmutable::today()->startOfWeek(CarbonInterface::MONDAY);
        $weekEnd = $weekStart->addDays(6);
        $name = trim($request->string('tukang')->toString());
        $projectRows = Proyek::with(['jenisPekerjaan', 'tukang', 'lokasi', 'kavling', 'payments' => fn ($query) => $query->orderBy('tanggal')->orderBy('id')])
            ->when($request->filled('jenis_pekerjaan_id'), fn ($query) => $query->where('jenis_pekerjaan_id', $request->integer('jenis_pekerjaan_id')))
            ->when($name !== '', fn ($query) => $query->where(function ($query) use ($name): void {
                $query->whereHas('tukang', fn ($query) => $query->where('name', 'like', '%'.$name.'%'))
                    ->orWhere('tukang_lain', 'like', '%'.$name.'%');
            }))
            ->orderBy('jenis_pekerjaan_id')->orderBy('id')->get();
        $plans = DB::table('proyek_weekly_pay_plans')->where('mulai', $weekStart->toDateString())
            ->whereIn('proyek_id', $projectRows->modelKeys())->get(['proyek_id', 'jumlah', 'jumlah_disetujui'])->keyBy('proyek_id');
        $projectRows = $projectRows->map(fn (Proyek $project): array => [
            'project' => $project,
            'summary' => $project->paymentSummary($project->payments),
            'has_plan' => $plans->has($project->id),
            'plan' => (int) ($plans->get($project->id)?->jumlah ?? 0),
            'approved' => $this->approvedAmount($plans->get($project->id)),
        ]);
        $showProposalsOnly = $request->boolean('rencana');
        if ($showProposalsOnly) {
            $projectRows = $projectRows->filter(fn (array $row): bool => $row['plan'] > 0)->values();
        }
        $jobTypes = JenisPekerjaan::orderBy('name')->get(['id', 'name']);
        $totals = [
            'value' => $projectRows->sum(fn (array $row): int => $row['summary']['value']),
            'paid' => $projectRows->sum(fn (array $row): int => $row['summary']['total']),
            'remaining' => $projectRows->sum(fn (array $row): int => $row['summary']['remaining']),
            'plan' => $projectRows->sum(fn (array $row): int => $row['plan']),
            'approved' => $projectRows->sum(fn (array $row): int => $row['approved']),
        ];

        $data = compact('weekStart', 'weekEnd', 'projectRows', 'jobTypes', 'name', 'totals', 'showProposalsOnly');
        if ($request->routeIs('dashboard.projects.pdf')) {
            $html = view('dashboard-projects-pdf', $data)->render();

            return response($renderer->render($html, [51, 46, 36, 36, 36, 36, 36]), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="rekap-proyek-'.$weekStart->format('Ymd').'.pdf"',
                'Cache-Control' => 'private, no-store',
            ]);
        }

        return view('dashboard-projects', $data);
    }

    public function storePlan(Request $request, Proyek $proyek): RedirectResponse
    {
        $data = $request->validate([
            'mulai' => ['required', 'date_format:Y-m-d'],
            'jumlah' => ['required', 'integer', 'between:0,9999999999999'],
            'filter_jenis_pekerjaan_id' => ['nullable', 'integer', 'exists:jenis_pekerjaans,id'],
            'filter_tukang' => ['nullable', 'string', 'max:100'],
            'filter_rencana' => ['nullable', 'boolean'],
        ]);
        $weekStart = CarbonImmutable::today()->startOfWeek(CarbonInterface::MONDAY)->toDateString();
        if ($data['mulai'] !== $weekStart) {
            throw ValidationException::withMessages(['mulai' => 'Pekan telah berganti. Muat ulang rincian proyek sebelum menyimpan rencana gajian.']);
        }

        DB::table('proyek_weekly_pay_plans')->upsert([[
            'proyek_id' => $proyek->id,
            'mulai' => $weekStart,
            'jumlah' => $data['jumlah'],
            'created_at' => now(),
            'updated_at' => now(),
        ]], ['proyek_id', 'mulai'], ['jumlah', 'updated_at']);

        $filters = array_filter([
            'jenis_pekerjaan_id' => $data['filter_jenis_pekerjaan_id'] ?? null,
            'tukang' => $data['filter_tukang'] ?? null,
            'rencana' => $data['filter_rencana'] ?? null,
        ], fn ($value): bool => $value !== null && $value !== '');

        return redirect()->route('dashboard.projects', $filters)->withFragment('dashboard-projects')->with('status', 'Rencana gajian pekan ini tersimpan.');
    }

    public function storeApproval(Request $request, Proyek $proyek): RedirectResponse
    {
        $data = $request->validate([
            'mulai' => ['required', 'date_format:Y-m-d'],
            'jumlah_disetujui' => ['required', 'integer', 'between:0,9999999999999'],
            'filter_jenis_pekerjaan_id' => ['nullable', 'integer', 'exists:jenis_pekerjaans,id'],
            'filter_tukang' => ['nullable', 'string', 'max:100'],
            'filter_rencana' => ['nullable', 'boolean'],
        ]);
        $weekStart = CarbonImmutable::today()->startOfWeek(CarbonInterface::MONDAY)->toDateString();
        if ($data['mulai'] !== $weekStart) {
            throw ValidationException::withMessages(['mulai' => 'Pekan telah berganti. Muat ulang rincian proyek sebelum menyimpan persetujuan.']);
        }

        $plan = DB::table('proyek_weekly_pay_plans')->where('proyek_id', $proyek->id)->where('mulai', $weekStart);
        if (! $plan->exists()) {
            throw ValidationException::withMessages(['jumlah_disetujui' => 'Isi rencana gajian proyek ini terlebih dahulu.']);
        }
        $plan->update(['jumlah_disetujui' => $data['jumlah_disetujui'], 'updated_at' => now()]);

        $filters = array_filter([
            'jenis_pekerjaan_id' => $data['filter_jenis_pekerjaan_id'] ?? null,
            'tukang' => $data['filter_tukang'] ?? null,
            'rencana' => $data['filter_rencana'] ?? null,
        ], fn ($value): bool => $value !== null && $value !== '');

        return redirect()->route('dashboard.projects', $filters)->withFragment('dashboard-projects')->with('status', 'Nilai gajian yang disetujui tersimpan.');
    }
}
