@extends('layouts.app')
@section('title', 'Pembayaran pekan ini')
@section('content')
<div class="page-heading">
    <h1>Pembayaran pekan ini<span class="heading-dot">.</span></h1>
    <div class="project-toolbar">
        <a class="btn btn-print" href="{{ route('dashboard.payments.pdf') }}" target="_blank" rel="noopener">Cetak PDF</a>
        <a class="btn btn-secondary" href="{{ route('dashboard') }}">Kembali ke dashboard</a>
    </div>
</div>
<section class="project-card">
    <div class="dashboard-section-heading">
        <h2>{{ $weekStart->translatedFormat('d M Y') }} – {{ $weekEnd->translatedFormat('d M Y') }}</h2>
        <a class="btn btn-secondary" href="{{ route('dashboard.projects', ['rencana' => 1]) }}">Lihat pengajuan</a>
    </div>
    <div class="dashboard-project-scroll">
        @include('dashboard-payments-table')
    </div>
</section>
@endsection
