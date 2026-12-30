@extends('layouts.app')
@section('title', 'Pengguna')
@section('content')
<div class="page-heading"><div><h1>Pengguna<span class="heading-dot">.</span></h1></div><button type="button" class="btn btn-primary" id="add-user"><x-icon name="plus" /><span>Tambah pengguna</span></button></div>
<section class="table-card" aria-label="Daftar pengguna">
    <div class="table-card-heading"><div class="table-title"><span class="table-title-icon"><x-icon name="users-round" /></span><div><h2>Daftar pengguna</h2></div></div></div>
    <div id="table-error" class="inline-alert error table-error" role="alert" hidden>Data gagal dimuat. Periksa koneksi Anda. <button type="button" id="retry-table">Coba lagi</button></div>
    <table id="users-table" class="display" data-source="{{ route('users.data') }}" data-base-url="{{ route('users.index') }}" aria-label="Daftar pengguna">
        <thead><tr><th class="col-number">No</th><th>Nama pengguna</th><th>Email</th><th>Peran</th><th>Bergabung</th><th>Aksi</th></tr></thead>
        <tbody></tbody>
    </table>
</section>
<dialog id="user-modal" class="user-modal" aria-labelledby="modal-title" aria-describedby="modal-description">
    <div class="modal-heading"><span class="modal-icon"><x-icon name="user-round-plus" /></span><button type="button" class="icon-button" data-close-modal aria-label="Tutup modal"><x-icon name="x" /></button></div>
    <h2 id="modal-title">Tambah pengguna</h2><p id="modal-description" class="modal-description">Berikan akses ruang kerja kepada anggota tim Anda.</p>
    <form id="user-form" novalidate>
        <div id="form-error" class="inline-alert error" role="alert" tabindex="-1" hidden></div>
        <div class="field"><label for="user-name">Nama lengkap <span class="required">*</span></label><input id="user-name" name="name" type="text" placeholder="Nama lengkap pengguna" required maxlength="100" autocomplete="name" aria-describedby="error-name"><p class="field-error" id="error-name" data-error="name"></p></div>
        <div class="field"><label for="user-username">Username <span class="required">*</span></label><input id="user-username" name="username" type="text" required maxlength="100" autocomplete="off" aria-describedby="error-username"><p class="field-error" id="error-username" data-error="username"></p></div>
        <div class="field"><label for="user-email">Alamat email <span class="required">*</span></label><input id="user-email" name="email" type="email" placeholder="nama@perusahaan.com" required maxlength="255" autocomplete="off" inputmode="email" autocapitalize="none" aria-describedby="error-email"><p class="field-error" id="error-email" data-error="email"></p></div>
        <div class="field"><label for="user-role">Peran pengguna <span class="required">*</span></label><select id="user-role" name="role" required aria-describedby="error-role"><option value="user">Pengguna</option><option value="admin">Administrator</option><option value="mandor">Mandor</option></select><p class="field-error" id="error-role" data-error="role"></p></div>
        <div class="password-fields"><div class="field"><label for="user-password">Kata sandi <span class="required" data-password-required>*</span></label><input id="user-password" name="password" type="password" placeholder="Kata sandi baru" minlength="8" maxlength="255" autocomplete="new-password" aria-describedby="error-password password-hint"><p class="field-error" id="error-password" data-error="password"></p></div><div class="field"><label for="user-password-confirmation">Konfirmasi kata sandi</label><input id="user-password-confirmation" name="password_confirmation" type="password" placeholder="Ulangi kata sandi" maxlength="255" autocomplete="new-password"></div></div>
        <p class="field-hint" id="password-hint">Minimal 8 karakter, dengan huruf besar, huruf kecil, dan angka. <span id="edit-password-hint" hidden>Kosongkan untuk mempertahankan kata sandi.</span></p>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-close-modal>Batal</button><button type="submit" class="btn btn-primary" id="save-user"><span class="spinner" hidden></span><span data-button-label>Simpan pengguna</span><x-icon name="check" /></button></div>
    </form>
</dialog>
@endsection