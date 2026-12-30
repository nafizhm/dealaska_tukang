<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="@yield('theme-color', '#142e35')">
    <meta name="description" content="Ruang kerja Dealaska Tukang. Masuk untuk mengelola pekerjaan dan tim Anda.">
    <title>@yield('title', 'Dashboard') · Dealaska Tukang</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <script>
        try {
            const savedTheme = localStorage.getItem('dealaska-theme');
            document.documentElement.dataset.theme = savedTheme === 'dark' ? 'dark' : 'light';
        } catch { document.documentElement.dataset.theme = 'light'; }
    </script>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="@yield('body-class')">
    @yield('body')
</body>
</html>
