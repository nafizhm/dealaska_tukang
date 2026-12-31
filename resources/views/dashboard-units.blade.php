@extends('layouts.app')
@section('title', 'Unit Sedang Progres')
@section('content')
@php($rupiah = fn (int $cents): string => 'Rp '.number_format($cents / 100, $cents % 100 === 0 ? 0 : 2, ',', '.'))
<div class="page-heading">
    <div><h1>Unit sedang progres<span class="heading-dot">.</span></h1><p>Daftar unit dengan pekerjaan yang belum selesai.</p></div>
    <a class="btn btn-secondary" href="{{ route('dashboard') }}">Kembali ke dashboard</a>
</div>
<section class="table-card" aria-label="Unit sedang progres">
    <div class="table-card-heading">
        <div class="table-title"><h2>Filter lokasi perumahan</h2></div>
        <form method="get" class="dashboard-project-filters">
            <div class="field"><label for="unit-location">Lokasi perumahan</label><select id="unit-location" name="lokasi" onchange="this.form.submit()"><option value="">Semua lokasi</option>@foreach ($locations as $location)<option value="{{ $location->id }}" @selected($locationId === $location->id)>{{ $location->nama_kavling }}</option>@endforeach</select></div>
        </form>
    </div>
        <div class="dashboard-project-scroll">
            <table class="dashboard-project-table dashboard-units-table">
                <thead><tr><th class="unit-number" scope="col">No.</th><th>Nama perumahan dan unit</th><th>Nama pekerjaan</th><th>Tukang</th><th>Nilai borongan</th><th>Progres %</th><th>Sisa bayar</th><th>Detail</th></tr></thead>
                @forelse ($units as $rows)
                <tbody>
                    @foreach ($rows as $row)
                        @php($project = $row['project'])
                        <tr>
                            @if ($loop->first)<td class="unit-number" rowspan="{{ $rows->count() }}">{{ $loop->parent->iteration }}</td>@endif
                            @if ($loop->first)<td rowspan="{{ $rows->count() }}"><strong>{{ $project->lokasi?->nama_kavling ?: 'Tanpa lokasi' }}</strong><small>{{ $project->kavling?->kode_kavling ?: 'Tanpa unit' }}</small></td>@endif
                            <td>{{ $project->jenisPekerjaan->name }}</td>
                            <td>{{ $project->displayTukangName() }}</td>
                            <td class="dashboard-money">{{ $rupiah($row['summary']['value']) }}</td>
                            <td>{{ (float) $project->pengerjaan_persen }}%</td>
                            <td class="dashboard-money">{{ $rupiah($row['summary']['remaining']) }}</td>
                            <td><a class="btn btn-secondary" href="{{ route('proyek.detail', $project) }}">Detail</a></td>
                        </tr>
                    @endforeach
                </tbody>
                @empty
                <tbody>
                    <tr><td colspan="8">Tidak ada unit yang sedang progres pada lokasi yang dipilih.</td></tr>
                </tbody>
                @endforelse
                @php($jobs = $units->collapse())
                <tfoot>
                    <tr>
                        <th scope="row" colspan="4">Jumlah {{ $units->count() }} unit · {{ $jobs->count() }} pekerjaan</th>
                        <td class="dashboard-money">{{ $rupiah($jobs->sum('summary.value')) }}</td>
                        <td></td>
                        <td class="dashboard-money">{{ $rupiah($jobs->sum('summary.remaining')) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

</section>
@endsection
