@extends('layouts.app')
@section('title', 'Jenis Pekerjaan')
@section('content')
<div class="page-heading"><div><h1>Jenis Pekerjaan<span class="heading-dot">.</span></h1></div><button type="button" class="btn btn-primary" id="add-user"><x-icon name="plus" /><span>Tambah jenis pekerjaan</span></button></div>
<section class="table-card" aria-label="Daftar jenis pekerjaan">
    <div class="table-card-heading"><div class="table-title"><span class="table-title-icon"><x-icon name="layers" /></span><div><h2>Daftar jenis pekerjaan</h2></div></div></div>
    <div id="table-error" class="inline-alert error table-error" role="alert" hidden>Data gagal dimuat. Periksa koneksi Anda. <button type="button" id="retry-table">Coba lagi</button></div>
    <table id="users-table" data-entity="jenis-pekerjaan" class="display" data-source="{{ route('jenis-pekerjaan.data') }}" data-base-url="{{ route('jenis-pekerjaan.index') }}" aria-label="Daftar jenis pekerjaan">
        <thead><tr><th class="col-number">No</th><th>Nama pekerjaan</th><th>Jenis pekerjaan</th><th>Satuan pekerjaan</th><th>Nilai Borongan</th><th>Keterangan</th><th>Aksi</th></tr></thead>
        <tbody></tbody>
    </table>
</section>
<dialog id="user-modal" class="user-modal" aria-labelledby="modal-title" >
    <div class="modal-heading"><span class="modal-icon"><x-icon name="layers" /></span><button type="button" class="icon-button" data-close-modal aria-label="Tutup modal"><x-icon name="x" /></button></div>
    <h2 id="modal-title">Tambah jenis pekerjaan</h2><p id="modal-description" class="modal-description"></p>
    <form id="user-form" novalidate>
        <div id="form-error" class="inline-alert error" role="alert" tabindex="-1" hidden></div>
        <div class="field"><label for="user-name">Nama pekerjaan <span class="required">*</span></label><input id="user-name" name="name" type="text" placeholder="Masukkan nama pekerjaan" required maxlength="150" autocomplete="name" aria-describedby="error-name"><p class="field-error" id="error-name" data-error="name"></p></div>
        <div class="field"><label for="user-jenis">Jenis pekerjaan <span class="required">*</span></label><select id="user-jenis" name="jenis" required aria-describedby="error-jenis"><option value="unit">Unit rumah</option><option value="non_unit">Non unit (Fasum)</option></select><p class="field-error" id="error-jenis" data-error="jenis"></p></div>
        <div class="field"><label for="user-satuan">Satuan pekerjaan <span class="required">*</span></label><select id="user-satuan" name="satuan" required aria-describedby="error-satuan"><option value="" disabled>Pilih satuan</option><option>Unit</option><option>M2</option><option>M</option></select><p class="field-error" id="error-satuan" data-error="satuan"></p></div>
        <div class="field"><label for="user-nilai">Nilai Borongan (Rp) <span class="required">*</span></label><input id="user-nilai" name="nilai_borongan" type="text" data-number-format="currency" data-decimals="2" maxlength="22" inputmode="decimal" required aria-describedby="error-nilai_borongan"><p class="field-error" id="error-nilai_borongan" data-error="nilai_borongan"></p></div>
        <div class="field"><label for="user-keterangan">Keterangan</label><textarea id="user-keterangan" name="keterangan" rows="3" maxlength="2000" aria-describedby="error-keterangan"></textarea><p class="field-error" id="error-keterangan" data-error="keterangan"></p></div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-close-modal>Batal</button><button type="submit" class="btn btn-primary" id="save-user"><span class="spinner" hidden></span><span data-button-label>Simpan jenis pekerjaan</span><x-icon name="check" /></button></div>
    </form>
</dialog>
@endsection
