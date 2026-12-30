<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekap pembayaran proyek {{ $project->id }} · {{ $project->displayTukangName() }}</title>
    <style>
        :root { font: 14px/1.4 Arial, sans-serif; color: #1c2421; }
        body { max-width: 850px; margin: 24px auto; padding: 0 16px; }
        .report-title { padding: 8px 12px; text-align: center; color: #fff; background: #9c2929; }
        h1 { margin: 0; font-size: 20px; }
        .project-heading { padding: 8px 12px; text-align: center; background: #ffeb92; border: 1px solid #646b64; border-bottom: 0; }
        .project-heading p { margin: 2px 0 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #646b64; padding: 5px 8px; text-align: left; }
        thead th { background: #f2f3ee; }
        tr { break-inside: avoid; }
        .money { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .recap-totals { margin-top: 10px; break-inside: avoid; }
        .recap-totals .retention { background: #f8dfdc; }
        .recap-totals .weekly { background: #d9edba; }
        .report-table { overflow-x: auto; }
        @page { size: A4 portrait; margin: 12mm; }
        @media print {
            :root { font-size: 10pt; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            body { max-width: none; margin: 0; padding: 0; }
            .report-table { overflow: visible; }
        }
    </style>
</head>
<body>
@php
    $rupiah = fn (int $cents): string => 'Rp '.number_format($cents / 100, 2, ',', '.');
    $runningBalance = $summary['value'];
@endphp
<header class="report-title"><h1>Rekap pembayaran proyek</h1></header>
<div class="project-heading">
    <strong>{{ $project->jenisPekerjaan->name }} · {{ $project->displayTukangName() }}</strong>
    @if($project->lokasi || $project->kavling)
        <p>{{ $project->lokasi?->nama_kavling }} {{ $project->kavling?->kode_kavling }}</p>
    @endif
</div>
<div class="report-table">
    <table aria-label="Riwayat pembayaran">
        <thead><tr><th scope="col">Tanggal</th><th scope="col">Jenis</th><th class="money" scope="col">Borongan</th><th class="money" scope="col">Ambil</th><th class="money" scope="col">Sisa</th></tr></thead>
        <tbody>
            <tr>
                <td>{{ $project->tgl_mulai->format('d/m/Y') }}</td><td>Borongan awal</td>
                <td class="money">{{ $rupiah($summary['value']) }}</td><td class="money">–</td><td class="money">{{ $rupiah($runningBalance) }}</td>
            </tr>
            @foreach($transactions as $transaction)
                @php
                    $cash = $transaction->cashAmountCents();
                    $runningBalance -= $cash;
                @endphp
                <tr>
                    <td>{{ $transaction->tanggal->format('d/m/Y') }}</td>
                    <td>{{ match ($transaction->jenis) { 'kasbon' => 'Kasbon', 'retensi' => 'Pencairan retensi', default => 'Pembayaran' } }}</td>
                    <td class="money">–</td><td class="money">{{ $rupiah($cash) }}</td><td class="money">{{ $rupiah($runningBalance) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<table class="recap-totals" aria-label="Ringkasan rekap">
    <tbody>
        <tr><th scope="row">Total pengambilan</th><td class="money">{{ $rupiah($summary['total']) }}</td></tr>
        <tr><th scope="row">Sisa proyek</th><td class="money">{{ $rupiah($summary['remaining']) }}</td></tr>
        <tr class="retention"><th scope="row">Retensi belum dicairkan</th><td class="money">{{ $rupiah($summary['retention_remaining']) }}</td></tr>
        <tr class="weekly"><th scope="row">Ambil minggu ini ({{ $weekStart->format('d/m') }} – {{ $weekEnd->format('d/m/Y') }})</th><td class="money">{{ $rupiah($weekTotal) }}</td></tr>
    </tbody>
</table>
</body>
</html>
