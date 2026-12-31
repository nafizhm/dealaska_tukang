@extends('layouts.app')
@section('title', 'Log aktivitas pengguna')
@section('content')
<div class="activity-log">
<div class="page-heading"><h1>Log aktivitas pengguna<span class="heading-dot">.</span></h1></div>
<form class="dashboard-project-filters" method="GET" action="{{ route('activity.index') }}">
    <div class="field"><label for="q">Pengguna, proyek, atau transaksi</label><input id="q" name="q" type="search" maxlength="150" value="{{ request('q') }}"></div>
    <div class="field"><label for="tanggal">Tanggal (WIB)</label><input id="tanggal" name="tanggal" type="date" value="{{ request('tanggal') }}"></div>
    <div class="field"><label for="aksi">Tindakan</label><select id="aksi" name="aksi"><option value="">Semua tindakan</option>
        @foreach($actions as $action)<option @selected(request('aksi') === $action)>{{ $action }}</option>@endforeach
    </select></div>
    <button class="btn btn-primary">Terapkan filter</button>
    <a class="btn btn-secondary" href="{{ route('activity.index') }}">Reset</a>
</form>
<p class="field-hint">Urutan terbaru lebih dulu. Tanda → menunjukkan nilai sebelum dan sesudah perubahan. Tanda — berarti nilai belum ada atau sudah dihapus.</p>
@forelse($logs as $log)
    <article class="project-card activity-record" data-action="{{ $log->action }}">
        <div class="project-card-top">
            <h2><span class="activity-action">{{ $log->action }}</span> {{ $log->subject }} <span class="activity-result {{ $log->successful ? '' : 'failed' }}">{{ $log->successful ? 'Berhasil' : 'Gagal' }}</span></h2>
            <time>{{ date('d/m/Y H:i:s', strtotime($log->created_at)) }} WIB</time>
        </div>
        <strong>{{ $log->actor }}</strong>
        <span class="field-hint"> · IP {{ $log->ip }} · Log #{{ $log->id }}</span>
        @foreach(explode("\n", $log->details) as $line)
            <p>{{ $line }}</p>
        @endforeach
    </article>
@empty
    <p class="project-empty">Belum ada aktivitas yang sesuai.</p>
@endforelse
<nav class="project-toolbar">
    @if($logs->previousPageUrl())<a class="btn btn-secondary" href="{{ $logs->previousPageUrl() }}">Lebih baru</a>@endif
    @if($logs->nextPageUrl())<a class="btn btn-secondary" href="{{ $logs->nextPageUrl() }}">Lebih lama</a>@endif
</nav>
</div>
@endsection
