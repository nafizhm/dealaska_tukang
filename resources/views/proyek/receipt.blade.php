<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kwitansi #{{ $payment->id }}</title>
    <style>
        :root { font: 14px/1.5 Arial, sans-serif; color: #20353b; background: #edf2ef; }
        body { margin: 0; padding: 16px; }
        .receipt-sheet { max-width: 680px; margin: auto; padding: 24px; border: 1px solid #d8e3dc; border-radius: 10px; background: #fff; }
        header { border-bottom: 2px solid #176457; padding-bottom: 14px; margin-bottom: 16px; }
        h1 { font-size: 22px; margin: 0; color: #176457; }
        header p { margin: 4px 0 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 9px 8px; text-align: left; border-bottom: 1px solid #e3ebe6; vertical-align: top; overflow-wrap: anywhere; }
        thead th { background: #eaf3ef; }
        tbody th { width: 34%; font-weight: 600; }
        .total { background: #eaf3ef; font-weight: 700; }
        .signature { text-align: right; margin-top: 28px; }
        .signature span { display: block; margin-top: 50px; }
        @page { size: A4 portrait; margin: 15mm; }
        @media print { :root { background: white; } body { padding: 0; } .receipt-sheet { border: 0; padding: 0; } }
        @media (max-width: 420px) { body { padding: 8px; } .receipt-sheet { padding: 12px; } th, td { padding: 7px 5px; } }
    </style>
</head>
<body>
@php($rupiah = fn (int $cents): string => 'Rp '.number_format($cents / 100, 2, ',', '.'))
<article class="receipt-sheet">
    <header>
        <h1>KWITANSI PEMBAYARAN</h1>
        <p>DEALASKA TUKANG · No. KWT-{{ $payment->id }}</p>
        <p>Tanggal {{ $payment->tanggal->format('d/m/Y') }}</p>
    </header>
    <table aria-label="Rincian kwitansi">
        <thead><tr><th>Uraian</th><th>Keterangan</th></tr></thead>
        <tbody>
            <tr><th scope="row">Nomor kwitansi</th><td>KWT-{{ $payment->id }}</td></tr>
            <tr><th scope="row">Tanggal</th><td>{{ $payment->tanggal->format('d/m/Y') }}</td></tr>
            <tr><th scope="row">Diterima dari</th><td>DEALASKA TUKANG</td></tr>
            <tr><th scope="row">Penerima</th><td>{{ $project->displayTukangName() }}</td></tr>
            <tr><th scope="row">Proyek</th><td>{{ $project->kode_proyek ?: '#'.$project->id }}</td></tr>
            <tr><th scope="row">Pekerjaan</th><td>{{ $project->jenisPekerjaan->name }}</td></tr>
            <tr><th scope="row">Lokasi / unit</th><td>{{ trim(($project->lokasi?->nama_kavling ?? '').' / '.($project->kavling?->kode_kavling ?? ''), ' /') ?: '-' }}</td></tr>
            <tr><th scope="row">Jenis transaksi</th><td>{{ match($payment->jenis) { 'kasbon' => 'Kasbon', 'retensi' => 'Pencairan retensi', default => 'Pembayaran proyek' } }}</td></tr>
            <tr class="total"><th scope="row">Jumlah diterima</th><td>{{ $rupiah($payment->cashAmountCents()) }}</td></tr>
            <tr><th scope="row">Keterangan</th><td>{{ $payment->keterangan ?: '-' }}</td></tr>
            <tr><th scope="row">Nilai proyek</th><td>{{ $rupiah($summary['value']) }}</td></tr>
            <tr><th scope="row">Total uang diambil</th><td>{{ $rupiah($summary['total']) }}</td></tr>
            <tr><th scope="row">Sisa proyek</th><td>{{ $rupiah($summary['remaining']) }}</td></tr>
        </tbody>
    </table>
    <p class="signature">Penerima,<span>{{ $project->displayTukangName() }}</span></p>
</article>
</body>
</html>
