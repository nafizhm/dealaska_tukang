@extends('layouts.app')
@section('title', 'Gaji Tukang')
@section('content')
@php
    $labels = [6 => 'Minggu', 0 => 'Senin', 1 => 'Selasa', 2 => 'Rabu', 3 => 'Kamis', 4 => 'Jumat', 5 => 'Sabtu'];
    $rupiah = fn (int|float $value): string => 'Rp '.number_format($value, $value == floor($value) ? 0 : 2, ',', '.');
@endphp
<div class="payroll-page" id="tukang-payroll" data-save-url="{{ route('gaji-tukang.store') }}" data-start="{{ $start->toDateString() }}" data-version="{{ $week->versi ?? 0 }}">
    <div class="page-heading">
        <div><h1>Gaji Tukang<span class="heading-dot">.</span></h1><p>Absensi dan gaji mingguan</p></div>
        <div class="project-toolbar payroll-controls">
            <a class="btn btn-secondary" href="{{ route('tukang.index') }}">Data tukang</a>
            <a class="btn btn-print" id="payroll-print" href="{{ route('gaji-tukang.recap', ['minggu' => $start->toDateString()]) }}" target="_blank" rel="noopener">Cetak rekap</a>
        </div>
    </div>

    <section class="table-card payroll-card" aria-labelledby="payroll-period">
        <div class="table-card-heading">
            <div>
                <h2 id="payroll-period">{{ $start->locale('id')->translatedFormat('d F Y') }} – {{ $start->addDays(6)->locale('id')->translatedFormat('d F Y') }}</h2>
                <p class="field-hint" id="payroll-status" role="status">{{ $week ? 'Rekap pekan sudah tersimpan.' : 'Rekap pekan belum disimpan.' }}</p>
            </div>
        </div>
        <div class="payroll-controls payroll-options">
            <form method="GET" action="{{ route('gaji-tukang.index') }}" class="payroll-week-form">
                <div><label for="payroll-week">Pilih tanggal dalam pekan</label><input type="date" id="payroll-week" name="minggu" value="{{ $start->toDateString() }}" required></div>
                <button class="btn btn-primary" type="submit">Tampilkan</button>
            </form>
            <div class="project-toolbar">
                <a class="btn btn-secondary" href="{{ route('gaji-tukang.index', ['minggu' => $start->subWeek()->toDateString()]) }}">Pekan sebelumnya</a>
                <a class="btn btn-secondary" href="{{ route('gaji-tukang.index', ['minggu' => $start->addWeek()->toDateString()]) }}">Pekan berikutnya</a>
            </div>
        </div>
        @if($rows->isNotEmpty())
            <details class="payroll-controls payroll-help">
                <summary>Kode absensi dan cara hitung</summary>
                <p>Jam masuk, M (masuk), dan R (ruko) dihitung 1 hari. Isi ½ atau 0.5 untuk setengah hari. I (izin), S (sakit), A (alpa), L (libur), PL (proyek lain), dan kolom kosong tidak menambah hari masuk.</p>
                <p>Gaji dihitung dari jumlah hari masuk dikali tarif per hari, ditambah bonus pekan ini. Tarif disimpan bersama rekap dan dapat diatur di Data Tukang.</p>
            </details>
            <form id="payroll-form">
                <div class="payroll-table-wrap">
                    <table class="payroll-table" role="table" aria-label="Absensi dan gaji mingguan">
                        <thead><tr>
                            <th scope="col">Nama tukang</th>
                            @foreach($labels as $index => $label)
                                <th scope="col" class="payroll-day">
                                    {{ $label }}<small>{{ $start->addDays($index)->format('d/m') }}</small>
                                    <button class="btn btn-secondary payroll-controls payroll-fill" type="button" data-payroll-fill="{{ $index }}" aria-label="Isi semua masuk hari {{ $label }}" aria-pressed="false">Semua M</button>
                                </th>
                            @endforeach
                            <th scope="col">Hari masuk</th><th scope="col" class="payroll-amount">Gaji per hari</th><th scope="col">Lembur</th><th scope="col" class="payroll-amount">Total gaji</th>
                        </tr></thead>
                        <tbody>
                            @foreach($rows as $row)
                                <tr data-payroll-worker="{{ $row['worker']->id }}" data-rate="{{ $row['rate'] }}">
                                    <th scope="row">{{ $row['worker']->name }}</th>
                                    @foreach($labels as $index => $label)
                                        <td class="payroll-day" data-label="{{ $label }}">
                                            <input type="text" class="payroll-attendance" data-day="{{ $index }}" value="{{ $row['days'][$index] }}" maxlength="5" list="payroll-codes" autocomplete="off" aria-label="{{ $row['worker']->name }} hari {{ $label }}">
                                        </td>
                                    @endforeach
                                    <td data-label="Hari masuk"><strong data-payroll-days>{{ number_format($row['attendance'], $row['attendance'] == floor($row['attendance']) ? 0 : 1, ',', '.') }}</strong></td>
                                    <td class="payroll-amount" data-label="Gaji per hari">{{ $rupiah($row['rate']) }}</td>
                                    <td data-label="Lembur"><input type="text" data-payroll-bonus data-number-format="currency" data-decimals="0" inputmode="numeric" maxlength="13" value="{{ $row['bonus'] }}" aria-label="Lembur {{ $row['worker']->name }}"></td>
                                    <td data-label="Total gaji" class="payroll-row-total"><strong data-payroll-total>{{ $rupiah($row['total']) }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <datalist id="payroll-codes">
                    <option value="M">Masuk</option><option value="R">Ruko</option><option value="½">Setengah hari</option>
                    <option value="I">Izin</option><option value="S">Sakit</option><option value="A">Alpa</option>
                    <option value="L">Libur</option><option value="PL">Proyek lain</option>
                </datalist>
                <div class="payroll-bottom">
                    <div><span>Total gaji pekan ini</span><strong id="payroll-grand-total">{{ $rupiah($rows->sum('total')) }}</strong></div>
                    <button class="btn btn-primary payroll-controls" type="submit" id="payroll-save">Simpan absensi pekan</button>
                </div>
            </form>
        @else
            <p class="payroll-help">Belum ada tukang Harian yang aktif. Atur jenis dan status tukang melalui Data Tukang.</p>
        @endif
    </section>
</div>
@endsection
