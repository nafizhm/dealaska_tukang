<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap gaji tukang {{ $start->format('d/m/Y') }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        :root { font: 11px/1.4 Arial, sans-serif; color: #20353b; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        body { margin: 0; }
        header { margin-bottom: 14px; padding: 12px 16px; background: #17454c; color: #fff; }
        h1 { margin: 0; font-size: 20px; }
        header p { margin: 3px 0 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #afbeb8; padding: 6px; text-align: center; }
        thead th { background: #e8f2ec; }
        tbody tr { break-inside: avoid; }
        th:first-child, td:first-child { text-align: left; }
        .money { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        tfoot th, tfoot td { background: #dcfce7; font-weight: 700; }
        .empty { padding: 18px; text-align: center; }
    </style>
</head>
<body>
@php
    $labels = [6 => 'Minggu', 0 => 'Senin', 1 => 'Selasa', 2 => 'Rabu', 3 => 'Kamis', 4 => 'Jumat', 5 => 'Sabtu'];
    $rupiah = fn (int|float $value): string => 'Rp '.number_format($value, $value == floor($value) ? 0 : 2, ',', '.');
@endphp
<header>
    <h1>Rekap gaji tukang</h1>
    <p>{{ $start->locale('id')->translatedFormat('d F Y') }} – {{ $start->addDays(6)->locale('id')->translatedFormat('d F Y') }}{{ $week ? '' : ' · Belum disimpan' }}</p>
</header>
<table aria-label="Rekap absensi dan gaji mingguan">
    <thead>
        <tr>
            <th scope="col">Nama tukang</th>
            @foreach($labels as $index => $label)
                <th scope="col">{{ $label }}<br>{{ $start->addDays($index)->format('d/m') }}</th>
            @endforeach
            <th scope="col">Hari masuk</th>
            <th scope="col" class="money">Gaji per hari</th>
            <th scope="col" class="money">Lembur</th>
            <th scope="col" class="money">Total gaji</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $row)
            <tr>
                <th scope="row">{{ $row['worker']->name }}</th>
                @foreach($labels as $index => $label)
                    @php($day = $row['days'][$index])
                    <td>{{ $day === '' ? '—' : $day }}</td>
                @endforeach
                <td>{{ number_format($row['attendance'], $row['attendance'] == floor($row['attendance']) ? 0 : 1, ',', '.') }}</td>
                <td class="money">{{ $rupiah($row['rate']) }}</td>
                <td class="money">{{ $rupiah($row['bonus']) }}</td>
                <td class="money">{{ $rupiah($row['total']) }}</td>
            </tr>
        @empty
            <tr><td class="empty" colspan="12">Belum ada tukang harian untuk pekan ini.</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr><th scope="row" colspan="11">Total gaji pekan ini</th><td class="money">{{ $rupiah($rows->sum('total')) }}</td></tr>
    </tfoot>
</table>
</body>
</html>
