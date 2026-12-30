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
@endsection
