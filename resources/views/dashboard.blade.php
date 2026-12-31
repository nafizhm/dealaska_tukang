@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php
    $rupiah = fn (int $cents): string => 'Rp '.number_format($cents / 100, $cents % 100 === 0 ? 0 : 2, ',', '.');
@endphp
<div class="page-heading">
    <h1>Dashboard<span class="heading-dot">.</span></h1>
    <span class="date-badge"><x-icon name="calendar-days" /> {{ now()->locale('id')->translatedFormat('d F Y') }}</span>
</div>

<section class="dashboard-section" aria-labelledby="dashboard-project-title">
    <div class="dashboard-section-heading">
        <h2 id="dashboard-project-title">Statistik proyek</h2>
        <a class="btn btn-secondary" href="{{ route('proyek.index') }}">Daftar proyek</a>
    </div>
    <dl class="dashboard-stats">
        <div class="project-card dashboard-stat dashboard-stat-link">
            <dt>Jumlah proyek</dt><dd>{{ number_format($statistics['projects'], 0, ',', '.') }}</dd>
            <small>{{ number_format($statistics['in_progress'], 0, ',', '.') }} sedang dikerjakan</small>
            <a class="dashboard-stat-overlay" href="{{ route('dashboard.projects') }}" aria-label="Lihat rincian {{ $statistics['projects'] }} proyek"></a>
        </div>
        <div class="project-card dashboard-stat dashboard-stat-link">
            <dt>Unit sedang progres</dt><dd>{{ number_format($unitsInProgress, 0, ',', '.') }}</dd>
            <small>Lihat pekerjaan aktif per unit</small>
            <a class="dashboard-stat-overlay" href="{{ route('dashboard.units') }}" aria-label="Lihat unit yang sedang progres"></a>
        </div>
        <div class="project-card dashboard-stat">
            <dt>Total borongan aktif</dt><dd>{{ $rupiah($statistics['contract_value']) }}</dd>
        </div>
        <div class="project-card dashboard-stat">
            <dt>Sisa belum terbayar</dt><dd>{{ $rupiah($statistics['contract_remaining']) }}</dd>
            <small>Proyek yang sedang dikerjakan</small>
        </div>
        <div class="project-card dashboard-stat">
            <dt>Retensi belum terbayar</dt><dd>{{ $rupiah($statistics['retention_remaining']) }}</dd>
            <small>Semua proyek</small>
        </div>
    </dl>
</section>

<section class="dashboard-section" aria-labelledby="dashboard-payroll-title">
    <div class="dashboard-section-heading">
        <div>
            <h2 id="dashboard-payroll-title">Pembayaran pekan ini</h2>
            <p class="field-hint">{{ $weekStart->locale('id')->translatedFormat('d M Y') }} – {{ $weekEnd->locale('id')->translatedFormat('d M Y') }}</p>
        </div>
    </div>
    <dl class="dashboard-stats dashboard-week">
        <div class="project-card dashboard-stat">
            <dt>Gaji harian pekan ini</dt><dd>{{ $rupiah($statistics['daily_wages']) }}</dd>
            <small>{{ $payrollWeek ? 'Dari rekap absensi tersimpan' : 'Rekap absensi pekan ini belum disimpan' }}</small>
        </div>
        <div class="project-card dashboard-stat">
            <dt>Borongan pekan ini</dt><dd>{{ $rupiah($statistics['weekly_contracts']) }}</dd>
            <small>Pembayaran tercatat, kasbon dicatat terpisah</small>
        </div>
        <div class="project-card dashboard-stat dashboard-stat-link dashboard-payroll-plan">
            <dt>Rencana gajian diajukan</dt><dd>{{ $rupiah($statistics['weekly_plans']) }}</dd>
            <small>Pekan ini, belum termasuk pembayaran</small>
            <a class="dashboard-stat-overlay" href="{{ route('dashboard.projects', ['rencana' => 1]) }}" aria-label="Lihat rincian rencana gajian pekan ini yang diajukan"></a>
        </div>
        <div class="project-card dashboard-stat dashboard-stat-link">
            <dt>Gaji borongan disetujui</dt><dd>{{ $rupiah($statistics['weekly_approved']) }}</dd>
            <small>Mengikuti kolom Disetujui</small>
            <a class="dashboard-stat-overlay" href="{{ route('dashboard.projects', ['rencana' => 1]) }}" aria-label="Lihat persetujuan gaji borongan"></a>
        </div>
        <div class="project-card dashboard-stat dashboard-week-total dashboard-stat-link">
            <dt>Total pembayaran pekan ini</dt><dd>{{ $rupiah($statistics['weekly_total']) }}</dd>
            <small>Gaji harian + borongan disetujui</small>
            <a class="dashboard-stat-overlay" href="{{ route('dashboard.payments') }}" aria-label="Lihat rincian total pembayaran pekan ini"></a>
        </div>
    </dl>
</section>
<div class="dashboard-section">
    <section class="project-card">
        <div class="dashboard-section-heading">
            <h2>Rekap pekerjaan</h2>
            <span class="field-hint">Proyek belum selesai</span>
        </div>
        <div class="dashboard-project-scroll">
            <table class="dashboard-project-table dashboard-recap-table">
                <thead><tr><th>No.</th><th>Jenis Pekerjaan</th><th>Proyek</th>@foreach ($locations as $location)<th class="dashboard-recap-location">{{ $location->nama_singkat ?: $location->nama_kavling }}</th>@endforeach<th>Nilai Proyek</th><th>Belum Terbayar</th><th>Detail</th></tr></thead>
                <tbody>
                @forelse ($jobGroups as $jobId => $rows)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $rows->first()['project']->jenisPekerjaan->name }}</td>
                        <td>{{ $rows->count() }}</td>
                        @foreach ($locations as $location)<td class="dashboard-recap-location">{{ $rows->locationCounts[$location->id] }}</td>@endforeach
                        <td class="dashboard-money">{{ $rupiah($rows->sum('value')) }}</td>
                        <td class="dashboard-money">{{ $rupiah($rows->sum('remaining')) }}</td>
                        <td><a class="btn btn-secondary dashboard-detail-button" href="{{ route('dashboard.job-detail', $jobId) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="{{ 6 + $locations->count() }}">Tidak ada proyek yang sedang dikerjakan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
<div class="dashboard-section">
    <section class="project-card">
        <div class="dashboard-section-heading">
            <div>
                <h2>Tukang harian</h2>
                <p class="field-hint">{{ $weekStart->format('d/m/Y') }} – {{ $weekEnd->format('d/m/Y') }}</p>
            </div>
            <a class="btn btn-secondary" href="{{ route('gaji-tukang.index', ['minggu' => $weekStart->toDateString()]) }}">Rekap gaji tukang</a>
        </div>
        <div class="dashboard-project-scroll">
            <table class="dashboard-project-table">
                <thead><tr><th>No.</th><th>Nama Tukang</th><th>Jumlah Masuk</th><th>Jumlah Gaji</th><th>Detail</th></tr></thead>
                <tbody>
                @forelse ($dailyWorkers as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $row['worker']->name }}</td>
                        <td>{{ str_replace('.', ',', (string) $row['attendance']) }} hari</td>
                        <td class="dashboard-money">{{ $rupiah($row['wages']) }}</td>
                        <td><button type="button" class="btn btn-secondary" data-dashboard-detail="worker-{{ $row['worker']->id }}" aria-haspopup="dialog">Detail</button></td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada tukang harian.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<dialog class="user-modal dashboard-project-dialog" id="dashboard-project-detail-units" aria-labelledby="dashboard-units-title">
    <div class="modal-heading">
        <h2 id="dashboard-units-title">Unit sedang progres</h2>
        <form method="dialog"><button class="icon-button" aria-label="Tutup"><x-icon name="x" /></button></form>
    </div>
    @forelse ($unitGroups as $unitKey => $rows)
        @php($firstProject = $rows->first()['project'])
        <section class="dashboard-unit-detail">
            <h3>{{ $firstProject->lokasi?->nama_kavling ?? 'Tanpa lokasi' }}{{ $firstProject->kavling?->kode_kavling ? ' / '.$firstProject->kavling->kode_kavling : '' }}</h3>
            <table class="dashboard-project-table">
                <thead><tr><th>Pekerjaan</th><th>Progres</th><th>Tukang</th><th>Detail</th></tr></thead>
                <tbody>
                @foreach ($rows as $row)
                    @php($project = $row['project'])
                    <tr>
                        <td>{{ $project->jenisPekerjaan->name }}</td>
                        <td>{{ (float) $project->pengerjaan_persen }}%</td>
                        <td>{{ $project->displayTukangName() }}</td>
                        <td><a class="btn btn-secondary" href="{{ route('proyek.detail', $project) }}">Buka proyek</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>
    @empty
        <p>Tidak ada unit yang sedang progres.</p>
    @endforelse
</dialog>

@foreach ($dailyWorkers as $row)
    <dialog class="user-modal dashboard-attendance" id="dashboard-project-detail-worker-{{ $row['worker']->id }}" aria-labelledby="worker-title-{{ $row['worker']->id }}">
        <div class="modal-heading">
            <h2 id="worker-title-{{ $row['worker']->id }}">Absensi {{ $row['worker']->name }}</h2>
            <form method="dialog"><button class="icon-button" aria-label="Tutup"><x-icon name="x" /></button></form>
        </div>
        <table class="dashboard-project-table">
            <thead><tr><th>Hari</th><th>Tanggal</th><th>Absensi</th></tr></thead>
            <tbody>
            @foreach ($row['days'] as $index => $day)
                @php($date = $weekStart->addDays($index)->locale('id'))
                <tr>
                    <td>{{ $date->translatedFormat('l') }}</td>
                    <td>{{ $date->format('d/m/Y') }}</td>
                    <td>{{ match ($day) { 'M' => 'Masuk', '0.5', '½' => 'Setengah hari', '' => 'Belum diisi', default => $day } }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="dashboard-dialog-totals">
            <span>Tarif harian <strong>{{ $rupiah($row['rate'] * 100) }}</strong></span>
            <span>Tambahan <strong>{{ $rupiah($row['bonus'] * 100) }}</strong></span>
            <span>Jumlah gaji <strong>{{ $rupiah($row['wages']) }}</strong></span>
        </div>
    </dialog>
@endforeach
@endsection
