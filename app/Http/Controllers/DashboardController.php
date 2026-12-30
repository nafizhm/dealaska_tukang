<?php

namespace App\Http\Controllers;

use App\Models\JenisPekerjaan;
use App\Models\Proyek;
use App\Models\ProyekPayment;
use App\Models\Tukang;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        if (! $request->user()->can('access-admin')) {
            return redirect()->route('progress.index');
        }

        $weekStart = CarbonImmutable::today()->startOfWeek(CarbonInterface::MONDAY);
        $weekEnd = $weekStart->addDays(5);
        $statistics = [
            'projects' => 0,
            'in_progress' => 0,
            'contract_value' => 0,
            'contract_paid' => 0,
            'contract_remaining' => 0,
            'retention_remaining' => 0,
        ];

        $projects = Proyek::select(['id', 'nilai_proyek', 'pengerjaan_persen', 'retensi_persen', 'retensi_nominal'])
            ->with('payments:id,proyek_id,jenis,jumlah,potongan_kasbon')
            ->lazyById(250);
        foreach ($projects as $project) {
            $summary = $project->paymentSummary($project->payments);
            $statistics['projects']++;
            $statistics['retention_remaining'] += $summary['retention_remaining'];

            if ((float) $project->pengerjaan_persen < 100) {
                $statistics['in_progress']++;
                $statistics['contract_value'] += $summary['value'];
                $statistics['contract_paid'] += $summary['total'];
                $statistics['contract_remaining'] += $summary['remaining'];
            }
        }

        $statistics['daily_workers'] = Tukang::where('jenis', 'harian')->where('status', 'aktif')->count();
        $payrollWeek = DB::table('tukang_payroll_weeks')->where('mulai', $weekStart->toDateString())->first();
        $statistics['daily_wages'] = $payrollWeek
            ? DB::table('tukang_payroll_entries')->where('week_id', $payrollWeek->id)->get(['hari', 'gaji_per_hari', 'tambahan_gaji'])
                ->sum(fn (object $entry): int => Tukang::weeklyWageCents(
                    json_decode($entry->hari, true, flags: JSON_THROW_ON_ERROR),
                    $entry->gaji_per_hari,
                    $entry->tambahan_gaji,
                ))
            : 0;

        $statistics['weekly_contracts'] = ProyekPayment::where('jenis', 'pembayaran')
            ->whereBetween('tanggal', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->lazyById(250, 'id')
            ->sum(fn (ProyekPayment $payment): int => $payment->cashAmountCents());
        $statistics['weekly_plans'] = (int) DB::table('proyek_weekly_pay_plans')->where('mulai', $weekStart->toDateString())->sum('jumlah') * 100;
        $statistics['weekly_total'] = $statistics['daily_wages'] + $statistics['weekly_contracts'];

        return view('dashboard', compact('statistics', 'weekStart', 'weekEnd', 'payrollWeek'));
    }

    public function projects(Request $request): View
    {
        $request->validate([
            'jenis_pekerjaan_id' => ['nullable', 'integer', 'exists:jenis_pekerjaans,id'],
            'tukang' => ['nullable', 'string', 'max:100'],
            'rencana' => ['nullable', 'boolean'],
        ]);
        $weekStart = CarbonImmutable::today()->startOfWeek(CarbonInterface::MONDAY);
        $weekEnd = $weekStart->addDays(5);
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
            'approved' => (int) ($plans->get($project->id)?->jumlah_disetujui ?? $plans->get($project->id)?->jumlah ?? 0),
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

        return view('dashboard-projects', compact('weekStart', 'weekEnd', 'projectRows', 'jobTypes', 'name', 'totals', 'showProposalsOnly'));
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
