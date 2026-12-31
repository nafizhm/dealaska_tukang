@extends('layouts.app')
@section('title', 'Rincian rekap pekerjaan')
@section('content')
@php($rupiah = fn (int $cents): string => 'Rp '.number_format($cents / 100, $cents % 100 === 0 ? 0 : 2, ',', '.'))
<div class="page-heading">
    <div><h1>{{ $jenisPekerjaan->name }}<span class="heading-dot">.</span></h1><p>Rincian rekap pekerjaan yang belum selesai.</p></div>
    <a class="btn btn-secondary" href="{{ route('dashboard') }}">Kembali ke dashboard</a>
</div>
<section class="table-card" aria-label="Rincian rekap pekerjaan">
    <div class="table-card-heading"><h2>{{ $rows->count() }} proyek</h2></div>
    <div class="dashboard-project-scroll">
        <table class="dashboard-project-table">
            <thead><tr><th>No.</th><th>Proyek</th><th>Lokasi unit</th><th>Tukang</th><th>Progres</th><th>Nilai proyek</th><th>Belum terbayar</th><th>Detail</th></tr></thead>
            <tbody>
                @forelse($rows as $row)
                    @php($project = $row['project'])
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $project->kode_proyek ?: '#'.$project->id }}</td>
                        <td>{{ trim(($project->lokasi?->nama_kavling ?? '').' / '.($project->kavling?->kode_kavling ?? ''), ' /') ?: 'Tanpa lokasi unit' }}</td>
                        <td>{{ $project->displayTukangName() }}</td>
                        <td>{{ (float) $project->pengerjaan_persen }}%</td>
                        <td class="dashboard-money">{{ $rupiah($row['summary']['value']) }}</td>
                        <td class="dashboard-money">{{ $rupiah($row['summary']['remaining']) }}</td>
                        <td><a class="btn btn-secondary dashboard-detail-button" href="{{ route('proyek.detail', $project) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8">Tidak ada proyek yang belum selesai untuk pekerjaan ini.</td></tr>
                @endforelse
            </tbody>
            <tfoot><tr><th scope="row" colspan="5">Jumlah {{ $rows->count() }} proyek</th><td class="dashboard-money">{{ $rupiah($rows->sum('summary.value')) }}</td><td class="dashboard-money">{{ $rupiah($rows->sum('summary.remaining')) }}</td><td></td></tr></tfoot>
        </table>
    </div>
</section>
@endsection
