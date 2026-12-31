@extends('layouts.app')
@section('title', $archive ? 'Arsip Proyek' : 'Proyek')
@section('content')
<div id="proyek-page" data-base="{{ route('proyek.index') }}" data-progress-base="{{ route('progress.index') }}" data-archive="{{ $archive ? '1' : '0' }}">
<div class="page-heading"><h1>{{ $archive ? 'Arsip Proyek' : 'Proyek' }}<span class="heading-dot">.</span></h1><div class="project-toolbar">
@if($archive)<a class="btn btn-secondary" href="{{ route('proyek.index') }}">Proyek aktif</a>@else<a class="btn btn-secondary" href="{{ route('proyek.archive') }}">Arsip</a><button class="btn btn-primary" type="button" id="add-project"><x-icon name="plus" />Tambah proyek</button>@endif
</div></div>
@if($archive)
<section class="table-card"><div id="project-list-error" class="inline-alert error table-error" hidden role="alert">Data gagal dimuat. <button type="button" id="reload-projects">Coba lagi</button></div><table id="project-archive" class="display" data-source="{{ route('proyek.archive-data') }}"><thead><tr><th>No</th><th>Kode proyek</th><th>Tgl mulai</th><th>Jenis pekerjaan</th><th>Tukang</th><th>Nilai proyek</th><th>Pembayaran</th><th>Pengerjaan</th><th>Aksi</th></tr></thead><tbody></tbody></table></section>
@else
<div class="project-filter"><label for="project-job-filter">Jenis proyek</label><select id="project-job-filter" aria-controls="project-list"><option value="">Semua jenis</option>@foreach($jobs as $job)<option value="{{ $job->id }}">{{ $job->name }}</option>@endforeach</select><label for="project-search">Cari proyek</label><input type="search" id="project-search" value="{{ request('search') }}" placeholder="Ketik kode, nama tukang, pekerjaan, lokasi atau kavling..." autocomplete="off" aria-controls="project-list"><p id="project-filter-count" role="status" aria-live="polite" aria-atomic="true"></p></div>
<div id="project-list-error" class="inline-alert error" hidden role="alert">Data gagal dimuat. <button type="button" id="reload-projects">Coba lagi</button></div>
<div id="project-list" class="project-grid">
@forelse($projects as $project)
<article class="project-card" data-project-id="{{ $project->id }}" data-project-job="{{ $project->jenis_pekerjaan_id }}" data-project-search="{{ $project->kode_proyek }} {{ $project->displayTukangName() }} {{ $project->jenisPekerjaan->name }} {{ $project->lokasi?->nama_kavling }} {{ $project->kavling?->kode_kavling }}">
<div class="project-card-top"><h2>{{ $project->jenisPekerjaan->name }}</h2><span class="date-badge">{{ $project->tgl_mulai->format('d/m/Y') }}</span></div>
<p class="project-code">{{ $project->kode_proyek }}</p>
@if($project->lokasi || $project->kavling)<p>{{ $project->lokasi?->nama_kavling }} / {{ $project->kavling?->kode_kavling }}</p>@endif
<p class="project-worker">{{ $project->displayTukangName() }}</p>
<p class="project-value">Rp {{ number_format((float) $project->nilai_proyek, 0, ',', '.') }}</p>
<div class="project-progress"><label>Pembayaran <strong>{{ (float)$project->pembayaran_persen }}%</strong></label><progress max="100" value="{{ $project->pembayaran_persen }}" aria-label="Pembayaran"></progress></div>
<div class="project-progress"><label>Pengerjaan <strong>{{ (float)$project->pengerjaan_persen }}%</strong></label><progress max="100" value="{{ $project->pengerjaan_persen }}" aria-label="Pengerjaan"></progress></div>
<div class="project-actions"><a class="btn project-action-detail" href="{{ route('proyek.detail', $project) }}" aria-label="Detail dan pembayaran proyek {{ $project->displayTukangName() }}">Detail</a><a class="btn project-action-progress" href="{{ route('progress.show', $project) }}" aria-label="Progres dan riwayat proyek {{ $project->displayTukangName() }}">Progres</a><button type="button" class="btn project-action-edit" data-project-edit="{{ $project->id }}">Edit</button><button type="button" class="btn project-action-delete" data-project-delete="{{ $project->id }}">Hapus</button></div>
</article>
@empty<div class="project-empty">Belum ada proyek aktif.</div>@endforelse
</div>
<p id="project-search-empty" class="project-empty" hidden>Tidak ada proyek yang cocok dengan pencarian.</p>
@endif
</div>
<dialog id="project-modal" class="user-modal" aria-labelledby="project-modal-title">
<div class="modal-heading"><h2 id="project-modal-title">Tambah proyek</h2><button type="button" class="icon-button" data-project-close aria-label="Tutup modal"><x-icon name="x" /></button></div>
<form id="project-form" novalidate>
<div id="project-form-error" class="inline-alert error" tabindex="-1" role="alert" hidden></div>
<div class="field"><label for="project-code">Kode proyek</label><input id="project-code" type="text" readonly aria-describedby="project-code-hint"><p class="field-hint" id="project-code-hint">Dibuat dari tanggal mulai dan nomor proyek saat disimpan.</p></div>
<div class="field"><label for="project-date">Tgl mulai <span class="required">*</span></label><input id="project-date" type="date" name="tgl_mulai" value="{{ now()->toDateString() }}" required aria-describedby="project-error-tgl_mulai"><p class="field-error" id="project-error-tgl_mulai" data-project-error="tgl_mulai"></p></div>
<div class="field"><label for="project-job">Jenis pekerjaan <span class="required">*</span></label><select id="project-job" name="jenis_pekerjaan_id" required aria-describedby="project-error-jenis_pekerjaan_id"><option value="">Pilih jenis pekerjaan</option>@foreach($jobs as $job)<option value="{{ $job->id }}" data-value="{{ $job->nilai_borongan }}" data-jenis="{{ $job->jenis }}">{{ $job->name }}</option>@endforeach</select><p class="field-error" id="project-error-jenis_pekerjaan_id" data-project-error="jenis_pekerjaan_id"></p></div>
<div id="project-unit-fields" hidden>
<div class="field"><label for="project-location">Lokasi <span class="required">*</span></label><select id="project-location" name="lokasi_id" aria-describedby="project-error-lokasi_id"><option value="">Pilih lokasi</option>@foreach($locations as $location)<option value="{{ $location->id }}">{{ $location->nama_kavling }}</option>@endforeach</select><p class="field-error" id="project-error-lokasi_id" data-project-error="lokasi_id"></p></div>
<div class="field"><label for="project-lot">Kavling <span class="required">*</span></label><select id="project-lot" name="kavling_id" aria-describedby="project-error-kavling_id"><option value="">Pilih lokasi terlebih dahulu</option></select><p class="field-error" id="project-error-kavling_id" data-project-error="kavling_id"></p></div>
</div>
<script type="application/json" id="project-lots-data">@json($lots)</script>
<div class="field"><label for="project-worker">Nama tukang <span class="required">*</span></label><select id="project-worker" name="tukang_id" required aria-describedby="project-error-tukang_id"><option value="">Pilih tukang</option>@foreach($workers as $worker)<option value="{{ $worker->id }}">{{ $worker->name }}{{ $worker->status === 'non_aktif' ? ' (Non aktif)' : '' }}</option>@endforeach</select><p class="field-error" id="project-error-tukang_id" data-project-error="tukang_id"></p></div>
<div class="field"><label for="project-other-workers">Tukang lain (opsional)</label><input id="project-other-workers" name="tukang_lain" type="text" maxlength="255" placeholder="Contoh: ANDY atau BANI/ANDY" aria-describedby="project-other-workers-hint project-error-tukang_lain"><p class="field-hint" id="project-other-workers-hint">Nama utama dapat dipakai di beberapa proyek. Pisahkan nama tambahan dengan /.</p><p class="field-error" id="project-error-tukang_lain" data-project-error="tukang_lain"></p></div>
<div class="field"><label for="project-value">Nilai proyek (Rp) <span class="required">*</span></label><input id="project-value" name="nilai_proyek" type="text" data-number-format="currency" data-decimals="2" inputmode="decimal" maxlength="22" required aria-describedby="project-error-nilai_proyek"><p class="field-error" id="project-error-nilai_proyek" data-project-error="nilai_proyek"></p></div>
<details id="project-payment-fields" hidden><summary>Status pembayaran</summary><div class="password-fields">
<div class="field"><label for="project-payment">Pembayaran (%)</label><input id="project-payment" name="pembayaran_persen" type="text" data-number-format="number" data-decimals="2" inputmode="decimal" maxlength="6" value="0" aria-describedby="project-error-pembayaran_persen"><p class="field-error" id="project-error-pembayaran_persen" data-project-error="pembayaran_persen"></p></div>
</div></details>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-project-close>Batal</button><button class="btn btn-primary" type="submit" id="save-project"><span class="spinner" hidden></span><span>Simpan</span></button></div>
</form>
</dialog>
@endsection
