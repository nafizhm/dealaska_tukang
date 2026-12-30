@extends('layouts.base')
@section('title', 'Masuk')
@section('body-class', 'login-page')
@section('body')
<main class="login-shell">
    <section class="login-story" aria-label="Dealaska Tukang">
        <a class="brand brand-light" href="{{ url('/') }}" aria-label="Dealaska Tukang"><x-brand /></a>
        <div class="story-copy">
            <span class="eyebrow"><span class="small-line"></span> RUANG KERJA, LEBIH TERTATA</span>
            <h1>Kerja hebat.<br>Dimulai dari<br><em>ruang yang tepat.</em></h1>
            <p>Satu tempat untuk langkah besar Anda.<br>Bangun hari yang lebih produktif bersama Dealaska.</p>
        </div>
        <div class="architecture" aria-hidden="true">
            <svg viewBox="0 0 640 340" fill="none">
                <defs><linearGradient id="wall" x1="100" y1="0" x2="550" y2="340" gradientUnits="userSpaceOnUse"><stop stop-color="#35545a"/><stop offset="1" stop-color="#1c3940"/></linearGradient><pattern id="grid" width="34" height="34" patternUnits="userSpaceOnUse"><path d="M34 0H0V34" stroke="#c3d2ce" stroke-opacity=".1" stroke-width=".5"/></pattern></defs>
                <path d="M0 280L320 120L640 280L320 440Z" fill="url(#grid)" stroke="#6b8586" stroke-opacity=".2"/>
                <path d="M128 257V125L320 32L513 125V257L320 353Z" fill="url(#wall)" stroke="#8ca3a2" stroke-opacity=".3"/>
                <path d="M128 125L320 220L513 125M320 220V353" stroke="#8ca3a2" stroke-opacity=".35"/>
                <path d="M182 151V94L320 26L459 94V151L320 220Z" fill="#28474e" stroke="#89a29e" stroke-opacity=".5"/>
                <path d="M182 94L320 162L459 94M320 162V220" stroke="#89a29e" stroke-opacity=".4"/>
                <path d="M240 122V61L320 21L400 61V122L320 162Z" fill="#3b5a5d" stroke="#9db3ac" stroke-opacity=".6"/>
                <path d="M240 61L320 101L400 61M320 101V162" stroke="#b9c8bc" stroke-opacity=".6"/>
                <path d="M356 264L408 238V307L356 333Z" fill="#c7986a"/><path d="M368 273L396 259V301L368 315Z" fill="#e1b88e"/>
                <path d="M161 174L204 195V235L161 214ZM234 210L278 232V272L234 250Z" fill="#17343a" stroke="#8ca3a2" stroke-opacity=".3"/>
                <path d="M35 278H108M72 242V315M529 242H605M567 207V278" stroke="#c7986a" stroke-opacity=".5" stroke-width=".8"/>
                <circle cx="72" cy="278" r="4" stroke="#c7986a"/><circle cx="567" cy="242" r="4" stroke="#c7986a"/>
                <path d="M108 113V62H211M482 286H543V316" stroke="#8ca3a2" stroke-opacity=".4" stroke-dasharray="4 6"/>
            </svg>
            <span class="architecture-label">A STRONG FOUNDATION FOR EVERY DAY</span>
        </div>
        <div class="story-footer"><span>Dirancang untuk tumbuh bersama.</span><span class="story-coordinate">EST. DEALASKA <span>↗</span></span></div>
    </section>
    <section class="login-panel">
        <div class="mobile-brand brand"><x-brand /></div>
        <div class="login-form-wrap">
            <div class="login-greeting"><x-icon name="fingerprint" /></div>
            <h2>Masuk ke ruang kerja.</h2>
            @if(session('status'))
                <div class="inline-alert success" role="status"><x-icon name="circle-check" /><span>{{ session('status') }}</span></div>
            @endif
            <form method="POST" action="{{ route('login.store') }}" data-loading-form class="login-form">
                @csrf
                <div class="field">
                    <label for="username">Username</label>
                    <div class="input-wrap"><x-icon name="users-round" /><input id="username" name="username" type="text" value="{{ old('username') }}" placeholder="Masukkan username" autocomplete="username" inputmode="text" autocapitalize="none" required maxlength="255" @error('username') aria-invalid="true" aria-describedby="username-error" @enderror></div>
                    @error('username')<p class="field-error" id="username-error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label for="password">Kata sandi</label>
                    <div class="input-wrap"><x-icon name="lock-keyhole" /><input id="password" name="password" type="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required maxlength="255" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror><button class="password-toggle" type="button" aria-label="Tampilkan kata sandi" aria-controls="password" data-password-toggle><x-icon name="eye" /></button></div>
                    @error('password')<p class="field-error" id="password-error">{{ $message }}</p>@enderror
                </div>
                <button class="btn btn-primary login-submit" type="submit"><span class="spinner" hidden></span><span data-button-label>Masuk sekarang</span><x-icon name="arrow-up-right" /></button>
            </form>
        </div>
        <footer class="login-footer"><span>© {{ date('Y') }} Dealaska Tukang</span><span><x-icon name="shield-check" /> Akses aman & terlindungi</span></footer>
    </section>
</main>
@endsection
