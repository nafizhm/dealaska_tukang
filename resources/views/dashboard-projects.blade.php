@extends('layouts.app')
@section('title', 'Rincian Proyek')
@section('content')
@php
    $rupiah = fn (int $cents): string => 'Rp '.number_format($cents / 100, $cents % 100 === 0 ? 0 : 2, ',', '.');
@endphp
<div class="page-heading">
    <h1>Rincian proyek<span class="heading-dot">.</span></h1>
    <div class="project-toolbar">
        <a class="btn btn-print" href="{{ route('dashboard.projects.pdf', request()->only(['rencana', 'jenis_pekerjaan_id', 'tukang'])) }}" target="_blank" rel="noopener">Cetak PDF</a>
        <a class="btn btn-secondary" href="{{ route('dashboard') }}">Kembali ke dashboard</a>
    </div>
</div>

<section class="dashboard-section" id="dashboard-projects" aria-labelledby="dashboard-projects-title">
    <div class="dashboard-section-heading">
        <div>
            <h2 id="dashboard-projects-title">Rincian proyek</h2>
            <p class="field-hint">Pengajuan untuk pekan {{ $weekStart->locale('id')->translatedFormat('d M Y') }} – {{ $weekEnd->locale('id')->translatedFormat('d M Y') }}.</p>
        </div>
    </div>
    @if(session('status'))<div class="inline-alert success" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="inline-alert error" role="alert">{{ $errors->first() }}</div>@endif
    <form class="dashboard-project-filters" method="GET" action="{{ route('dashboard.projects') }}#dashboard-projects">
        <div class="field"><label for="dashboard-job-filter">Jenis borongan</label><select id="dashboard-job-filter" name="jenis_pekerjaan_id"><option value="">Semua jenis</option>@foreach($jobTypes as $job)<option value="{{ $job->id }}" @selected(request('jenis_pekerjaan_id') == $job->id)>{{ $job->name }}</option>@endforeach</select></div>
        <div class="field"><label for="dashboard-worker-filter">Nama tukang</label><input id="dashboard-worker-filter" type="search" name="tukang" value="{{ $name }}" placeholder="Cari nama tukang"></div>
        <label class="dashboard-proposals-filter"><input type="checkbox" name="rencana" value="1" @checked($showProposalsOnly)> Hanya ada pengajuan</label>
        <button class="btn btn-primary" type="submit">Terapkan filter</button>
        <a class="btn btn-secondary" href="{{ route('dashboard.projects') }}#dashboard-projects">Reset</a>
    </form>
    <div class="table-card dashboard-project-card">
        <div class="table-card-heading"><h3>{{ number_format($projectRows->count(), 0, ',', '.') }} proyek ditampilkan</h3></div>
        <div class="dashboard-project-scroll"><table class="dashboard-project-table" aria-label="Rincian proyek">
            <thead><tr><th>Nama tukang</th><th>Lokasi unit</th><th class="dashboard-money">Nilai proyek</th><th class="dashboard-money">Sudah dibayar</th><th class="dashboard-money">Sisa</th><th class="dashboard-money">Pengajuan pekan ini</th><th class="dashboard-money">Disetujui</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($projectRows as $row)
                @php
                    $project = $row['project'];
                @endphp
                <tr>
                    <td data-label="Nama tukang"><strong>{{ $project->displayTukangName() }}</strong><small>{{ $project->jenisPekerjaan->name }}</small></td>
                    <td data-label="Lokasi unit">{{ trim(($project->lokasi?->nama_kavling ?? '').' / '.($project->kavling?->kode_kavling ?? ''), ' /') ?: '—' }}</td>
                    <td data-label="Nilai proyek" class="dashboard-money">{{ $rupiah($row['summary']['value']) }}</td>
                    <td data-label="Sudah dibayar" class="dashboard-money">{{ $rupiah($row['summary']['total']) }}</td>
                    <td data-label="Sisa" class="dashboard-money">{{ $rupiah($row['summary']['remaining']) }}</td>
                    <td data-label="Pengajuan pekan ini">
                        <form method="POST" action="{{ route('dashboard.project-plan.store', $project) }}" class="dashboard-plan-form">
                            @csrf
                            <input type="hidden" name="mulai" value="{{ $weekStart->toDateString() }}">
                            <input type="hidden" name="filter_jenis_pekerjaan_id" value="{{ request('jenis_pekerjaan_id') }}">
                            <input type="hidden" name="filter_tukang" value="{{ $name }}">
                            <input type="hidden" name="filter_rencana" value="{{ $showProposalsOnly ? 1 : 0 }}">
                            <input type="number" name="jumlah" value="{{ $row['plan'] }}" min="0" max="9999999999999" step="1" required aria-label="Pengajuan pekan ini {{ $project->displayTukangName() }} dalam rupiah">
                            <button class="btn btn-primary" type="submit">Simpan</button>
                        </form>
                    </td>
                    <td data-label="Disetujui">
                        <form method="POST" action="{{ route('dashboard.project-approval.store', $project) }}" class="dashboard-plan-form">
                            @csrf
                            <input type="hidden" name="mulai" value="{{ $weekStart->toDateString() }}">
                            <input type="hidden" name="filter_jenis_pekerjaan_id" value="{{ request('jenis_pekerjaan_id') }}">
                            <input type="hidden" name="filter_tukang" value="{{ $name }}">
                            <input type="hidden" name="filter_rencana" value="{{ $showProposalsOnly ? 1 : 0 }}">
                            <input type="number" name="jumlah_disetujui" value="{{ $row['approved'] }}" min="0" max="9999999999999" step="1" required aria-label="Gajian disetujui {{ $project->displayTukangName() }} dalam rupiah" @disabled(! $row['has_plan'])>
                            <button class="btn btn-primary" type="submit" @disabled(! $row['has_plan'])>Simpan</button>
                        </form>
                    </td>
                    <td data-label="Aksi"><button type="button" class="btn btn-secondary" data-dashboard-detail="{{ $project->id }}">Detail</button></td>
                </tr>
            @empty
                <tr><td colspan="8">Belum ada proyek yang cocok dengan filter.</td></tr>
            @endforelse
            </tbody>
            <tfoot><tr><th colspan="2" scope="row">Jumlah {{ number_format($projectRows->count(), 0, ',', '.') }} proyek</th><td class="dashboard-money">{{ $rupiah($totals['value']) }}</td><td class="dashboard-money">{{ $rupiah($totals['paid']) }}</td><td class="dashboard-money">{{ $rupiah($totals['remaining']) }}</td><td class="dashboard-money">{{ $rupiah($totals['plan'] * 100) }}</td><td class="dashboard-money">{{ $rupiah($totals['approved'] * 100) }}</td><td>—</td></tr></tfoot>
        </table></div>
    </div>
</section>

@foreach($projectRows as $row)
    @php
        $project = $row['project'];
        $runningBalance = $row['summary']['value'];
    @endphp
    <dialog class="user-modal dashboard-project-dialog" id="dashboard-project-detail-{{ $project->id }}" aria-labelledby="dashboard-project-detail-title-{{ $project->id }}">
        <div class="modal-heading"><h2 id="dashboard-project-detail-title-{{ $project->id }}">{{ $project->jenisPekerjaan->name }} · {{ $project->displayTukangName() }}</h2><form method="dialog"><button class="icon-button" type="submit" aria-label="Tutup rincian proyek"><x-icon name="x" /></button></form></div>
        <p class="field-hint">{{ trim(($project->lokasi?->nama_kavling ?? '').' / '.($project->kavling?->kode_kavling ?? ''), ' /') ?: 'Tanpa lokasi unit' }}</p>
        <div class="dashboard-project-scroll"><table class="dashboard-project-table" aria-label="Riwayat borongan {{ $project->displayTukangName() }}">
            <thead><tr><th>Tanggal</th><th>Uraian</th><th class="dashboard-money">Borongan</th><th class="dashboard-money">Ambil</th><th class="dashboard-money">Sisa</th><th>Keterangan</th></tr></thead>
            <tbody>
                <tr><td>{{ $project->tgl_mulai->format('d/m/Y') }}</td><td>Borongan awal</td><td class="dashboard-money">{{ $rupiah($runningBalance) }}</td><td>—</td><td class="dashboard-money">{{ $rupiah($runningBalance) }}</td><td>—</td></tr>
                @foreach($project->payments as $payment)
                    @php
                        $runningBalance -= $payment->cashAmountCents();
                    @endphp
                    <tr><td>{{ $payment->tanggal->format('d/m/Y') }}</td><td>{{ match($payment->jenis) { 'kasbon' => 'Kasbon', 'retensi' => 'Pencairan retensi', default => 'Pembayaran' } }}</td><td>—</td><td class="dashboard-money">{{ $rupiah($payment->cashAmountCents()) }}</td><td class="dashboard-money">{{ $rupiah($runningBalance) }}</td><td>{{ $payment->keterangan ?? '—' }}</td></tr>
                @endforeach
            </tbody>
        </table></div>
        <div class="dashboard-dialog-totals"><span>Sudah dibayar: <strong>{{ $rupiah($row['summary']['total']) }}</strong></span><span>Sisa: <strong>{{ $rupiah($row['summary']['remaining']) }}</strong></span><span>Retensi: <strong>{{ $rupiah($row['summary']['retention_remaining']) }}</strong></span></div>
        <p class="field-hint">Pengajuan pekan ini belum termasuk pembayaran baru.</p>
        <a class="btn btn-secondary" href="{{ route('proyek.detail', $project) }}">Buka halaman proyek</a>
    </dialog>
@endforeach

@endsection
