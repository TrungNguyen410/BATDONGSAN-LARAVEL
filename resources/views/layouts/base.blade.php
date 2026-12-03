<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Public pages give the full title (services/pageMeta.js); other pages give a short one. --}}
    {{-- Section content is already escaped by @section(name, value). --}}
    <title>{!! $__env->hasSection('page_title')
        ? $__env->yieldContent('page_title')
        : ($__env->hasSection('title') ? $__env->yieldContent('title').' · ' : '').e(config('app.name')) !!}</title>
    @hasSection('description')
        <meta name="description" content="@yield('description')">
    @endif
    @hasSection('noindex')
        <meta name="robots" content="noindex">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    {{-- Same order as frontend-react/src/main.jsx: tokens load after the legacy :root block so they win. --}}
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
    <link rel="stylesheet" href="{{ asset('css/gallery.css') }}">
    <link rel="stylesheet" href="{{ asset('css/detail.css') }}">
    <link rel="stylesheet" href="{{ asset('css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/card.css') }}">
    <link rel="stylesheet" href="{{ asset('css/blade.css') }}">
    @stack('styles')
    <script>
        // Port of hooks/useTheme.js: apply the saved theme before first paint.
        (function () {
            var stored = localStorage.getItem('travinh-theme');
            var theme = stored === 'light' || stored === 'dark'
                ? stored
                : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
    @yield('body')
    @stack('scripts')
</body>
</html>
