@php
    $rupiah = fn (int $cents): string => 'Rp '.number_format($cents / 100, $cents % 100 === 0 ? 0 : 2, ',', '.');
@endphp
@if ($pdf)
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><title>Pembayaran pekan ini</title></head>
<body>
<h1>Pembayaran pekan ini</h1>
<p>{{ $weekStart->format('d/m/Y') }} – {{ $weekEnd->format('d/m/Y') }}</p>
@endif
<table class="dashboard-project-table dashboard-units-table">
    <thead><tr><th>Tukang</th><th>Jenis pembayaran</th><th>Lokasi / Keterangan</th><th>Dasar perhitungan</th><th class="{{ $pdf ? 'money' : 'dashboard-money' }}">Jumlah</th></tr></thead>
    <tbody>
        @forelse ($dailyWorkers as $row)
            <tr>
                <td>{{ $row['worker']->name }}</td>
                <td>Harian</td>
                <td>{{ str_replace('.', ',', (string) $row['attendance']) }} hari × {{ $rupiah($row['rate'] * 100) }}</td>
                <td>Lembur {{ $rupiah($row['bonus'] * 100) }}</td>
                <td class="{{ $pdf ? 'money' : 'dashboard-money' }}">{{ $rupiah($row['wages']) }}</td>
            </tr>
        @empty
            <tr><td colspan="5">Tidak ada tukang harian.</td></tr>
        @endforelse
        @forelse ($contracts as $row)
            @php($project = $row['project'])
            <tr>
                <td>{{ $project->displayTukangName() }}</td>
                <td>{{ $project->jenisPekerjaan->name }}</td>
                <td>{{ trim(($project->lokasi?->nama_kavling ?? '').' / '.($project->kavling?->kode_kavling ?? ''), ' /') ?: $project->kode_proyek }}</td>
                <td>{{ $row['automatic'] ? 'Sesuai pengajuan (otomatis)' : 'Disetujui' }}</td>
                <td class="{{ $pdf ? 'money' : 'dashboard-money' }}">{{ $rupiah($row['amount']) }}</td>
            </tr>
        @empty
            <tr><td colspan="5">Tidak ada pengajuan borongan.</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr><th colspan="4">Gaji harian{{ $payrollWeek ? '' : ' (absensi belum disimpan)' }}</th><td class="{{ $pdf ? 'money' : 'dashboard-money' }}">{{ $rupiah($dailyTotal) }}</td></tr>
        <tr><th colspan="4">Gaji borongan disetujui</th><td class="{{ $pdf ? 'money' : 'dashboard-money' }}">{{ $rupiah($approvedTotal) }}</td></tr>
        <tr><th colspan="4">Total pembayaran pekan ini</th><td class="{{ $pdf ? 'money' : 'dashboard-money' }}">{{ $rupiah($total) }}</td></tr>
    </tfoot>
</table>
<p class="field-hint">Nominal otomatis mengikuti pengajuan sampai persetujuan diisi. Pembayaran borongan tercatat tidak ditambahkan lagi.</p>
@if ($pdf)
</body>
</html>
@endif
