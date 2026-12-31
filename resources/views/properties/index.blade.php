@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="page-heading"><div><h1>{{ $title }}<span class="heading-dot">.</span></h1></div>
@if($kind === 'kavling')
<div class="location-filter"><label for="location-filter">Lokasi</label><select id="location-filter"><option value="">Semua lokasi</option>@foreach($locations as $location)<option value="{{ $location->id }}">{{ $location->nama_kavling }}</option>@endforeach</select></div>
@endif
</div>
<section class="table-card" aria-label="Daftar {{ $title }}">
<div class="table-card-heading"><div class="table-title"><h2>Daftar {{ $title }}</h2></div></div>
<div id="property-error" class="inline-alert error table-error" role="alert" hidden>Data gagal dimuat. <button type="button" id="property-retry">Coba lagi</button></div>
<table id="property-table" class="display" data-kind="{{ $kind }}" data-source="{{ route('properties.data', $kind) }}" data-detail="{{ url('/'.$kind.'/detail') }}" aria-label="Daftar {{ $title }}">
<thead><tr><th>No</th>@if($kind === 'lokasi')<th>Nama lokasi</th><th>Nama singkat</th><th>Alamat</th><th>Jumlah kavling</th>@else<th>Kode kavling</th><th>Lokasi</th><th>Luas tanah (m&sup2;)</th><th>Luas bangunan (m&sup2;)</th><th>Harga jual</th><th>Status (kode)</th>@endif<th>Aksi</th></tr></thead><tbody></tbody>
</table>
</section>
<dialog class="user-modal property-modal" id="property-modal" aria-labelledby="property-title">
<div class="modal-heading"><h2 id="property-title">Detail {{ $title }}</h2><button type="button" class="icon-button" id="close-property" aria-label="Tutup detail"><x-icon name="x" /></button></div>
<dl id="property-details"></dl>
</dialog>
@if ($kind === 'lokasi')
<dialog class="user-modal" id="location-edit" aria-labelledby="location-edit-title">
    <div class="modal-heading">
        <h2 id="location-edit-title">Edit Lokasi</h2>
        <form method="dialog"><button class="icon-button" aria-label="Tutup"><x-icon name="x" /></button></form>
    </div>
    <form id="location-form" method="post">
        @csrf
        @method('PUT')
        <div class="field"><label for="location-name">Nama lokasi</label><input id="location-name" name="nama_kavling" required maxlength="200"></div>
        <div class="field"><label for="location-short">Nama singkat</label><input id="location-short" name="nama_singkat" required maxlength="15"></div>
        <div class="field"><label for="location-address">Alamat</label><textarea id="location-address" name="alamat" rows="3" required maxlength="10000"></textarea></div>
        <p role="alert" class="field-error"></p>
        <button type="submit" class="btn btn-primary">Simpan perubahan</button>
    </form>
</dialog>
@endif
@endsection

