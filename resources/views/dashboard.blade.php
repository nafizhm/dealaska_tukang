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
        <div class="project-card dashboard-stat">
            <dt>Total borongan aktif</dt><dd>{{ $rupiah($statistics['contract_value']) }}</dd>
        </div>
        <div class="project-card dashboard-stat">
            <dt>Borongan terbayar</dt><dd>{{ $rupiah($statistics['contract_paid']) }}</dd>
            <small>Proyek yang sedang dikerjakan</small>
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
        <a class="btn btn-secondary" href="{{ route('gaji-tukang.index', ['minggu' => $weekStart->toDateString()]) }}">Rekap gaji tukang</a>
    </div>
    <dl class="dashboard-stats dashboard-week">
        <div class="project-card dashboard-stat">
            <dt>Tukang harian aktif</dt><dd>{{ number_format($statistics['daily_workers'], 0, ',', '.') }}</dd>
        </div>
        <div class="project-card dashboard-stat">
            <dt>Gaji harian pekan ini</dt><dd>{{ $rupiah($statistics['daily_wages']) }}</dd>
            <small>{{ $payrollWeek ? 'Dari rekap absensi tersimpan' : 'Rekap absensi pekan ini belum disimpan' }}</small>
        </div>
        <div class="project-card dashboard-stat">
            <dt>Borongan pekan ini</dt><dd>{{ $rupiah($statistics['weekly_contracts']) }}</dd>
            <small>Pembayaran tercatat setelah potongan kasbon</small>
        </div>
        <div class="project-card dashboard-stat dashboard-stat-link">
            <dt>Rencana gajian diajukan</dt><dd>{{ $rupiah($statistics['weekly_plans']) }}</dd>
            <small>Pekan ini, belum termasuk pembayaran</small>
            <a class="dashboard-stat-overlay" href="{{ route('dashboard.projects', ['rencana' => 1]) }}" aria-label="Lihat rincian rencana gajian pekan ini yang diajukan"></a>
        </div>
        <div class="project-card dashboard-stat dashboard-week-total">
            <dt>Total pembayaran pekan ini</dt><dd>{{ $rupiah($statistics['weekly_total']) }}</dd>
            <small>Gaji harian ditambah borongan tercatat</small>
        </div>
    </dl>
</section>
@endsection
