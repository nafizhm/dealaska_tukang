@extends('layouts.app')
@section('title', 'Kasbon')
@section('content')
@php
    $kasbonFilters = request()->only('proyek', 'search', 'page');
    $canAddKasbon = auth()->user()->can('approve-kasbon');
@endphp
<div class="payment-detail kasbon-page">
    <div class="page-heading">
        <h1>Kasbon<span class="heading-dot">.</span></h1>
        <div class="project-toolbar">
            <a class="btn btn-secondary" href="{{ route('proyek.index') }}">Daftar proyek</a>
            @if($canAddKasbon)
                @if($editing)
                    <a class="btn btn-primary" href="{{ route('kasbon.index', $kasbonFilters + ['tambah' => 1]) }}" aria-haspopup="dialog">Tambah kasbon</a>
                @else
                    <button type="button" class="btn btn-primary" id="open-kasbon-entry" aria-haspopup="dialog">Tambah kasbon</button>
                @endif
            @endif
        </div>
    </div>
    @if(session('status'))<div class="inline-alert success" role="status">{{ session('status') }}</div>@endif
    @if($errors->any() && old('jenis') !== 'kasbon')
        <div class="inline-alert error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <section class="table-card payment-ledger" aria-labelledby="kasbon-table-title">
        <div class="table-card-heading"><h2 id="kasbon-table-title">Transaksi kasbon</h2></div>
        <form class="payment-week-filter kasbon-filter" method="GET" action="{{ route('kasbon.index') }}">
            <label for="kasbon-search">Cari transaksi</label>
            <input type="search" id="kasbon-search" name="search" value="{{ $search }}" placeholder="Nama tukang, pekerjaan, atau kavling">
            @if(request('proyek'))<input type="hidden" name="proyek" value="{{ request('proyek') }}">@endif
            <button class="btn btn-secondary" type="submit">Cari</button>
            @if($search !== '' || request('proyek'))<a class="btn btn-secondary" href="{{ route('kasbon.index') }}">Tampilkan semua</a>@endif
        </form>

        @if($transactions->isNotEmpty())
            <div class="payment-table-scroll">
                <table class="payment-table" role="table" aria-label="Transaksi kasbon">
                    <thead><tr><th scope="col">Tanggal</th><th scope="col">Tukang / proyek</th><th scope="col">Kasbon</th><th scope="col">Keterangan</th><th scope="col">Aksi</th></tr></thead>
                    <tbody>
                        @foreach($transactions as $transaction)
                            <tr data-payment-id="{{ $transaction->id }}">
                                <td data-label="Tanggal"><time datetime="{{ $transaction->tanggal->toDateString() }}">{{ $transaction->tanggal->format('d/m/Y') }}</time></td>
                                <td class="payment-note" data-label="Tukang / proyek">
                                    <strong>{{ $transaction->proyek->displayTukangName() }}</strong>
                                    <small>{{ $transaction->proyek->jenisPekerjaan->name }} · {{ $transaction->proyek->lokasi?->nama_kavling }} {{ $transaction->proyek->kavling?->kode_kavling }}</small>
                                </td>
                                <td class="payment-cash" data-label="Kasbon">Rp {{ number_format((float) $transaction->jumlah, 2, ',', '.') }}</td>
                                <td class="payment-note" data-label="Keterangan">{{ $transaction->keterangan ?? '–' }}</td>
                                <td class="payment-actions">
                                    <div class="row-actions">
                                        @if($transaction->bukti_path)
                                            <a class="btn btn-secondary" href="{{ route('kasbon.proof', $transaction) }}" target="_blank" rel="noopener"><x-icon name="eye" /> Lihat bukti</a>
                                        @endif
                                        <a class="btn btn-secondary" href="{{ route('proyek.detail', $transaction->proyek_id) }}">Detail proyek</a>
                                        <a class="btn btn-secondary" href="{{ route('kasbon.index', $kasbonFilters + ['edit' => $transaction->id]) }}" aria-haspopup="dialog">Edit</a>
                                        <form method="POST" action="{{ route('payments.destroy', $transaction) }}" data-kasbon-delete>
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-secondary" type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="kasbon-empty field-hint">Belum ada transaksi kasbon yang cocok.</p>
        @endif
        @if($transactions->hasPages())
            <nav class="project-toolbar kasbon-pagination" aria-label="Halaman kasbon">
                @if($transactions->previousPageUrl())<a class="btn btn-secondary" href="{{ $transactions->previousPageUrl() }}">Sebelumnya</a>@endif
                <span>Halaman {{ $transactions->currentPage() }} / {{ $transactions->lastPage() }}</span>
                @if($transactions->nextPageUrl())<a class="btn btn-secondary" href="{{ $transactions->nextPageUrl() }}">Berikutnya</a>@endif
            </nav>
        @endif
    </section>

    @if(! $canAddKasbon)
        <div class="project-card kasbon-request-link">
            <p>Ajukan kasbon dari halaman detail proyek.</p>
            <a class="btn btn-secondary" href="{{ request('proyek') ? route('proyek.detail', request('proyek')) : route('proyek.index') }}">Buka proyek</a>
        </div>
    @endif

    @if($editing || $canAddKasbon)
        <dialog class="user-modal payment-entry" id="kasbon-entry-modal" aria-labelledby="kasbon-entry-title" @if($editing || old('jenis') === 'kasbon' || request()->boolean('tambah')) data-reopen @endif>
            <div class="modal-heading">
                <h2 id="kasbon-entry-title">{{ $editing ? 'Edit kasbon' : 'Tambah kasbon' }}</h2>
                <form method="dialog"><button type="submit" class="icon-button" aria-label="Tutup modal"><x-icon name="x" /></button></form>
            </div>
            @if($errors->any() && old('jenis') === 'kasbon')
                <div class="inline-alert error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            <form method="POST" action="{{ $editing ? route('payments.update', $editing) : route('payments.store') }}" enctype="multipart/form-data" id="kasbon-entry-form" data-loading-form>
                @csrf
                @if($editing)
                    @method('PUT')
                    <input type="hidden" name="proyek_id" value="{{ $editing->proyek_id }}">
                @endif
                <input type="hidden" name="jenis" value="kasbon">
                <div class="field">
                    <label for="kasbon-project">Proyek / tukang</label>
                    <select id="kasbon-project" name="proyek_id" required @if($editing) disabled @endif>
                        <option value="">Pilih proyek</option>
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}" @selected((string) old('proyek_id', $editing?->proyek_id ?? request('proyek')) === (string) $project->id)>
                                {{ $project->displayTukangName() }} / {{ $project->jenisPekerjaan->name }} / {{ $project->lokasi?->nama_kavling }} {{ $project->kavling?->kode_kavling }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="kasbon-date">Tanggal</label>
                    <input id="kasbon-date" type="date" name="tanggal" value="{{ old('tanggal', $editing?->tanggal->toDateString() ?? now()->toDateString()) }}" required>
                </div>
                <div class="field">
                    <label for="kasbon-amount">Jumlah kasbon (Rp)</label>
                    <input id="kasbon-amount" type="text" name="jumlah" value="{{ old('jumlah', $editing?->jumlah) }}" data-number-format="currency" data-decimals="2" inputmode="decimal" maxlength="22" required>
                </div>
                <div class="field">
                    <label for="kasbon-note">Keterangan</label>
                    <textarea id="kasbon-note" name="keterangan" rows="2" maxlength="1000">{{ old('keterangan', $editing?->keterangan) }}</textarea>
                </div>
                <div class="field">
                    <label for="kasbon-proof">Lampiran bukti (opsional)</label>
                    <input id="kasbon-proof" type="file" name="bukti" accept="image/jpeg,image/png,image/webp,application/pdf" aria-describedby="kasbon-proof-hint">
                    <p class="field-hint" id="kasbon-proof-hint">JPG, PNG, WebP, atau PDF. Maksimal 5 MB.</p>
                    @if($editing?->bukti_path)
                        <p class="field-hint"><a href="{{ route('kasbon.proof', $editing) }}" target="_blank" rel="noopener">Lihat bukti saat ini</a>. Pilih file baru untuk menggantinya.</p>
                    @endif
                </div>
                <button class="btn btn-primary" type="submit"><span class="spinner" hidden></span><span data-button-label>Simpan kasbon</span></button>
            </form>
        </dialog>
    @endif
</div>
@endsection
