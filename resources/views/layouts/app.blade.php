@extends('layouts.base')
@section('body-class', 'app-page')
@section('body')
<div class="app-shell">
    <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
        <a class="brand brand-light" href="{{ route('dashboard') }}"><x-brand /></a>
        <button class="sidebar-close icon-button" type="button" data-menu-toggle aria-label="Tutup navigasi"><x-icon name="x" /></button>
        <nav>
            @can('access-admin')
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif><x-icon name="layout-dashboard" /><span>Dashboard</span><x-icon name="chevron-right" class="nav-arrow" /></a>
            <a href="{{ route('proyek.index') }}" class="nav-link {{ request()->routeIs('proyek.*', 'progress.*') ? 'active' : '' }}" @if(request()->routeIs('proyek.*', 'progress.*')) aria-current="page" @endif><x-icon name="layers" /><span>Proyek</span><x-icon name="chevron-right" class="nav-arrow" /></a>
            <a href="{{ route('kasbon.index') }}" class="nav-link {{ request()->routeIs('kasbon.*') ? 'active' : '' }}" @if(request()->routeIs('kasbon.*')) aria-current="page" @endif><x-icon name="layers" /><span>Kasbon</span><x-icon name="chevron-right" class="nav-arrow" /></a>
            <a href="{{ route('gaji-tukang.index') }}" class="nav-link {{ request()->routeIs('gaji-tukang.*') ? 'active' : '' }}" @if(request()->routeIs('gaji-tukang.*')) aria-current="page" @endif><x-icon name="calendar-days" /><span>Gaji Tukang</span><x-icon name="chevron-right" class="nav-arrow" /></a>
            <hr class="nav-divider">
            <a href="{{ route('tukang.index') }}" class="nav-link {{ request()->routeIs('tukang.*') ? 'active' : '' }}" @if(request()->routeIs('tukang.*')) aria-current="page" @endif><x-icon name="users-round" /><span>Tukang</span><x-icon name="chevron-right" class="nav-arrow" /></a>
            @foreach(['lokasi' => 'Lokasi', 'kavling' => 'Kavling'] as $key => $label)
                <a href="{{ route($key.'.index') }}" class="nav-link {{ request()->routeIs($key.'.*') ? 'active' : '' }}" @if(request()->routeIs($key.'.*')) aria-current="page" @endif><x-icon name="layers" /><span>{{ $label }}</span><x-icon name="chevron-right" class="nav-arrow" /></a>
            @endforeach
            <a href="{{ route('jenis-pekerjaan.index') }}" class="nav-link {{ request()->routeIs('jenis-pekerjaan.*') ? 'active' : '' }}" @if(request()->routeIs('jenis-pekerjaan.*')) aria-current="page" @endif><x-icon name="layers" /><span>Jenis Pekerjaan</span><x-icon name="chevron-right" class="nav-arrow" /></a>
            @can('manage-users')
                <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" @if(request()->routeIs('users.*')) aria-current="page" @endif><x-icon name="users-round" /><span>Pengguna</span><x-icon name="chevron-right" class="nav-arrow" /></a>
                <a href="{{ route('activity.index') }}" class="nav-link {{ request()->routeIs('activity.index') ? 'active' : '' }}" @if(request()->routeIs('activity.index')) aria-current="page" @endif><x-icon name="clipboard-list" /><span>Log aktivitas pengguna</span><x-icon name="chevron-right" class="nav-arrow" /></a>
            @endcan
            @endcan
        </nav>
    </aside>
    <button class="sidebar-backdrop" type="button" data-menu-toggle aria-label="Tutup navigasi" hidden></button>
    <div class="app-main">
        <header class="topbar">
            <div class="topbar-left"><button class="menu-toggle icon-button" type="button" data-menu-toggle aria-expanded="false" aria-controls="sidebar" aria-label="Buka navigasi"><x-icon name="menu" /></button><span class="breadcrumb">Ruang kerja <x-icon name="chevron-right" /> <strong>@yield('title')</strong></span><span class="mobile-app-name">dealaska<span> / ruang kerja</span></span></div>
            <div class="topbar-right"><button type="button" class="icon-button theme-toggle" id="theme-toggle" aria-label="Aktifkan mode gelap" title="Aktifkan mode gelap"><x-icon name="moon" /></button><div class="account"><span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><div class="account-copy"><strong>{{ auth()->user()->name }}</strong><span>{{ match(auth()->user()->role) { 'admin' => 'Administrator', 'mandor' => 'Mandor', default => 'Pengguna' } }}</span></div></div><form method="POST" action="{{ route('logout') }}" data-loading-form data-confirm-logout>@csrf<button class="icon-button logout-button" type="submit" aria-label="Keluar" title="Keluar"><span class="spinner" hidden></span><x-icon name="log-out" /></button></form></div>
        </header>
        <main class="page-content" id="main-content">@yield('content')</main>
    </div>
</div>
@endsection
