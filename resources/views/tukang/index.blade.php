@extends('layouts.app')
@section('title', 'Tukang')
@section('content')
<div class="page-heading"><div><h1>Tukang<span class="heading-dot">.</span></h1></div><button type="button" class="btn btn-primary" id="add-user"><x-icon name="plus" /><span>Tambah tukang</span></button></div>
<section class="table-card" aria-label="Daftar tukang">
    <div class="table-card-heading"><div class="table-title"><span class="table-title-icon"><x-icon name="users-round" /></span><div><h2>Daftar tukang</h2></div></div></div>
    <div id="table-error" class="inline-alert error table-error" role="alert" hidden>Data gagal dimuat. Periksa koneksi Anda. <button type="button" id="retry-table">Coba lagi</button></div>
    <table id="users-table" data-entity="tukang" class="display" data-source="{{ route('tukang.data') }}" data-base-url="{{ route('tukang.index') }}" aria-label="Daftar tukang">
        <thead><tr><th class="col-number">No</th><th>Nama tukang</th><th>No telp</th><th>No rek / Dana</th><th>Alamat</th><th>Jenis</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody></tbody>
    </table>
</section>
<dialog id="user-modal" class="user-modal" aria-labelledby="modal-title" >
    <div class="modal-heading"><span class="modal-icon"><x-icon name="user-round-plus" /></span><button type="button" class="icon-button" data-close-modal aria-label="Tutup modal"><x-icon name="x" /></button></div>
    <h2 id="modal-title">Tambah tukang</h2><p id="modal-description" class="modal-description"></p>
    <form id="user-form" novalidate>
        <div id="form-error" class="inline-alert error" role="alert" tabindex="-1" hidden></div>
        <div class="field"><label for="user-name">Nama lengkap <span class="required">*</span></label><input id="user-name" name="name" type="text" placeholder="Nama lengkap tukang" required maxlength="100" autocomplete="name" aria-describedby="error-name"><p class="field-error" id="error-name" data-error="name"></p></div>
        <div class="field"><label for="user-phone">No telp</label><input id="user-phone" name="phone" type="tel" inputmode="tel" maxlength="30" aria-describedby="error-phone"><p class="field-error" id="error-phone" data-error="phone"></p></div>
        <div class="field"><label for="user-no-rek-dana">No rek / Dana</label><input id="user-no-rek-dana" name="no_rek_dana" type="text" maxlength="100" placeholder="Contoh: BCA 1234567890 atau DANA 081234567890" aria-describedby="error-no-rek-dana"><p class="field-error" id="error-no-rek-dana" data-error="no_rek_dana"></p></div>
        <div class="field"><label for="user-address">Alamat</label><textarea id="user-address" name="address" rows="3" maxlength="2000" aria-describedby="error-address"></textarea><p class="field-error" id="error-address" data-error="address"></p></div>
        <div class="field"><label for="user-status">Status</label><select id="user-status" name="status"><option value="aktif">Aktif</option><option value="non_aktif">Non aktif</option></select><p class="field-error" id="error-status" data-error="status"></p></div>
        <div class="field">
            <label for="tukang-kind">Jenis tukang</label>
            <select id="tukang-kind" name="jenis" required aria-describedby="error-tukang-kind">
                <option value="harian">Harian</option>
                <option value="borongan">Borongan</option>
            </select>
            <p class="field-error" id="error-tukang-kind" data-error="jenis"></p>
        </div>
        <div class="field" id="daily-wage-field"><label for="tukang-daily-wage">Gaji per hari (Rp)</label><input id="tukang-daily-wage" name="gaji_per_hari" type="text" data-number-format="currency" data-decimals="0" inputmode="numeric" value="0" maxlength="13" required aria-describedby="error-gaji-per-hari"><p class="field-error" id="error-gaji-per-hari" data-error="gaji_per_hari"></p></div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-close-modal>Batal</button><button type="submit" class="btn btn-primary" id="save-user"><span class="spinner" hidden></span><span data-button-label>Simpan tukang</span><x-icon name="check" /></button></div>
    </form>
</dialog>
@endsection
