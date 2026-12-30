@extends('layouts.app')
@section('title', 'Progres pembangunan')
@section('content')
@php
    $rupiah = fn (int $cents): string => 'Rp '.number_format($cents / 100, 2, ',', '.');
@endphp
<div class="page-heading"><h1>Progres pembangunan<span class="heading-dot">.</span></h1><a class="btn btn-secondary" href="{{ route((float) $project->pengerjaan_persen >= 100 && (float) $project->pembayaran_persen >= 100 ? 'proyek.archive' : 'proyek.index') }}">Kembali ke proyek</a></div>
<article class="project-card progress-summary" id="progress-project">
<div class="project-card-top"><h2>{{ $project->jenisPekerjaan->name }}</h2><strong>{{ (float) $project->pengerjaan_persen }}%</strong></div>
@if($project->lokasi || $project->kavling)<p>{{ $project->lokasi?->nama_kavling }} / {{ $project->kavling?->kode_kavling }}</p>@endif
<p class="project-worker">{{ $project->displayTukangName() }}</p>
<div class="project-progress"><progress max="100" value="{{ $project->pengerjaan_persen }}" aria-label="Pengerjaan"></progress></div>
</article>
@if(session('status'))<div class="inline-alert success" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="inline-alert error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="progress-detail-grid">
<div class="progress-detail-main">
@if((float) $project->pengerjaan_persen >= 100)
<div class="inline-alert success" role="status">Pengerjaan sudah 100%. Progres tidak dapat diperbarui lagi.</div>
@else
@can('update-progress')
<section class="project-card progress-entry" id="progress-update">
<h2>Update progres</h2>
@include('proyek.progress-form')
</section>
@endcan
@endif
<section class="project-card progress-entry" id="progress-disbursement"><h2>Pengajuan pencairan</h2>
@can('update-progress')<form method="POST" action="{{ route('progress.disbursement-request', $project) }}">@csrf<div class="field"><label for="disbursement-amount">Jumlah yang diajukan (Rp)</label><input id="disbursement-amount" name="jumlah" type="number" min="1" step="0.01" required></div><div class="field"><label for="disbursement-note">Catatan</label><input id="disbursement-note" name="catatan" maxlength="1000"></div><button class="btn btn-primary">Ajukan pencairan</button></form>@endcan
@forelse($disbursementRequests as $disbursement)<article class="project-card"><strong>{{ ucfirst($disbursement->status) }}</strong> · Rp {{ number_format((float) $disbursement->jumlah, 0, ',', '.') }} diajukan @if($disbursement->status === 'disetujui') · Rp {{ number_format((float) $disbursement->jumlah_disetujui, 0, ',', '.') }} disetujui @endif<p class="field-hint">{{ $disbursement->catatan }}</p>@if($disbursement->status === 'menunggu' && auth()->user()->can('access-admin'))<form method="POST" action="{{ route('progress.disbursement-review', $disbursement) }}">@csrf @method('PUT')<div class="field"><label>Nominal disetujui (Rp)</label><input type="number" name="jumlah_disetujui" min="1" max="{{ $disbursement->jumlah }}" step="0.01" value="{{ $disbursement->jumlah }}"></div><button class="btn btn-primary" name="status" value="disetujui">Setujui</button> <button class="btn btn-secondary" name="status" value="ditolak">Tolak</button></form>@endif</article>@empty<p class="project-empty">Belum ada pengajuan pencairan.</p>@endforelse
</section>
<section class="progress-history" id="progress-history" aria-labelledby="progress-history-title">
    <h2 id="progress-history-title">Riwayat progres</h2>
    @forelse($updates as $update)
        <article class="project-card progress-record">
            <div class="progress-record-details">
                <strong>{{ (float) $update->pengerjaan_persen }}%</strong>
                <div>
                    <time datetime="{{ $update->created_at->toIso8601String() }}">
                        {{ $update->created_at->locale('id')->translatedFormat('d F Y') }} · {{ $update->created_at->format('H:i') }} WIB
                    </time>
                    <p class="field-hint">Diperbarui oleh {{ $update->user?->name ?? 'pengguna yang sudah dihapus' }}</p>
                </div>
            </div>
            @if($update->photos)
                <button type="button" class="btn btn-secondary progress-photo-button"
                    data-progress-photo-dialog="progress-photos-{{ $update->id }}"
                    aria-haspopup="dialog" aria-controls="progress-photos-{{ $update->id }}"
                    aria-label="Lihat {{ count($update->photos) }} foto progres {{ (float) $update->pengerjaan_persen }}%"
                    title="Lihat lampiran foto">
                    <x-icon name="eye" />
                </button>
                <dialog class="user-modal progress-photo-modal" id="progress-photos-{{ $update->id }}" aria-labelledby="progress-photos-title-{{ $update->id }}">
                    <div class="modal-heading">
                        <h2 id="progress-photos-title-{{ $update->id }}">Foto progres {{ (float) $update->pengerjaan_persen }}%</h2>
                        <form method="dialog">
                            <button type="submit" class="icon-button" aria-label="Tutup lampiran foto"><x-icon name="x" /></button>
                        </form>
                    </div>
                    <div class="progress-photo-grid">
                        @foreach($update->photos as $index => $photo)
                            <a href="{{ route('progress.photo', [$update, $index]) }}" target="_blank" rel="noopener">
                                <img src="{{ route('progress.photo', [$update, $index]) }}" alt="Foto progres {{ (float) $update->pengerjaan_persen }}% nomor {{ $loop->iteration }}" loading="lazy">
                            </a>
                        @endforeach
                    </div>
                </dialog>
            @endif
        </article>
    @empty
        <p class="project-empty">Belum ada laporan progres.</p>
    @endforelse
    @if($updates->hasPages())
        <nav class="project-toolbar" aria-label="Halaman riwayat">
            @if($updates->previousPageUrl())<a class="btn btn-secondary" href="{{ $updates->previousPageUrl() }}">Sebelumnya</a>@endif
            @if($updates->nextPageUrl())<a class="btn btn-secondary" href="{{ $updates->nextPageUrl() }}">Berikutnya</a>@endif
        </nav>
    @endif
</section>
</div>
<aside class="project-card progress-payments" id="progress-payments" aria-labelledby="progress-payments-title">
    <div class="progress-payments-heading">
        <h2 id="progress-payments-title">Rincian pembayaran</h2>
        @can('access-admin')
            <a class="btn btn-secondary" href="{{ route('proyek.detail', $project) }}">Detail proyek</a>
        @endcan
    </div>
    <dl class="progress-payment-summary">
        <div><dt>Nilai proyek</dt><dd>{{ $rupiah($paymentSummary['value']) }}</dd></div>
        <div><dt>Sudah diambil ({{ (float) $project->pembayaran_persen }}%)</dt><dd>{{ $rupiah($paymentSummary['total']) }}</dd></div>
        <div><dt>Sisa proyek</dt><dd>{{ $rupiah($paymentSummary['remaining']) }}</dd></div>
        <div><dt>Retensi belum dicairkan</dt><dd>{{ $rupiah($paymentSummary['retention_remaining']) }}</dd></div>
    </dl>
    @if($payments->isNotEmpty())
        <table class="progress-payment-table">
            <thead><tr><th scope="col">Tanggal</th><th scope="col">Jenis</th><th scope="col">Nominal bersih</th></tr></thead>
            <tbody>
                @foreach($payments as $payment)
                    <tr>
                        <td><time datetime="{{ $payment->tanggal->toDateString() }}">{{ $payment->tanggal->format('d/m/Y') }}</time></td>
                        <td>{{ match ($payment->jenis) { 'kasbon' => 'Kasbon', 'retensi' => 'Retensi', default => 'Pembayaran' } }}</td>
                        <td>{{ $rupiah($payment->cashAmountCents()) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="field-hint">Belum ada transaksi pembayaran pada halaman ini.</p>
    @endif
    @if($payments->previousPageUrl() || $payments->nextPageUrl())
        <nav class="project-toolbar progress-payment-pages" aria-label="Halaman pembayaran">
            @if($payments->previousPageUrl())<a class="btn btn-secondary" href="{{ $payments->previousPageUrl() }}">Sebelumnya</a>@endif
            @if($payments->nextPageUrl())<a class="btn btn-secondary" href="{{ $payments->nextPageUrl() }}">Berikutnya</a>@endif
        </nav>
    @endif
</aside>
</div>
@endsection
