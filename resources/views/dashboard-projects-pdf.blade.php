<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap pengajuan proyek</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { margin: 0; font: 11px/1.4 Arial, sans-serif; color: #17383d; print-color-adjust: exact; }
        h1 { font-size: 19px; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 6px; border: 1px solid #afbeb8; text-align: right; white-space: nowrap; }
        tr { break-inside: avoid; }
        thead { background: #17454c; color: white; }
        .text { text-align: left; white-space: normal; overflow-wrap: anywhere; }
        .total { background: #dcfce7; }
    </style>
</head>
<body>
@php
    $rupiah = fn (int $cents): string => 'Rp '.number_format($cents / 100, $cents % 100 === 0 ? 0 : 2, ',', '.');
@endphp
<h1>{{ $showProposalsOnly ? 'Pengajuan proyek pekan ini' : 'Rincian proyek' }}</h1>
<p>{{ $weekStart->format('d/m/Y') }} – {{ $weekEnd->format('d/m/Y') }} · {{ $projectRows->count() }} proyek</p>
<table>
    <thead><tr>
        <th class="text">Tukang / Pekerjaan</th><th class="text">Lokasi unit</th>
        <th>Nilai proyek</th><th>Sudah dibayar</th><th>Sisa</th><th>Pengajuan pekan ini</th><th>Disetujui</th>
    </tr></thead>
    <tbody>
        @forelse($projectRows as $row)
            @php
                $project = $row['project'];
            @endphp
            <tr>
                <td class="text"><strong>{{ $project->displayTukangName() }}</strong><br>{{ $project->jenisPekerjaan->name }}</td>
                <td class="text">{{ trim(($project->lokasi?->nama_kavling ?? '').' / '.($project->kavling?->kode_kavling ?? ''), ' /') ?: '—' }}</td>
                <td>{{ $rupiah($row['summary']['value']) }}</td>
                <td>{{ $rupiah($row['summary']['total']) }}</td>
                <td>{{ $rupiah($row['summary']['remaining']) }}</td>
                <td>{{ $rupiah($row['plan'] * 100) }}</td>
                <td>{{ $rupiah($row['approved'] * 100) }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="text">Belum ada proyek yang cocok dengan filter.</td></tr>
        @endforelse
        <tr class="total">
            <th colspan="2" class="text">Jumlah</th>
            <th>{{ $rupiah($totals['value']) }}</th><th>{{ $rupiah($totals['paid']) }}</th>
            <th>{{ $rupiah($totals['remaining']) }}</th><th>{{ $rupiah($totals['plan'] * 100) }}</th>
            <th>{{ $rupiah($totals['approved'] * 100) }}</th>
        </tr>
    </tbody>
</table>
<p>Kolom Disetujui mengikuti nominal pengajuan jika persetujuan belum diisi.</p>
</body>
</html>
