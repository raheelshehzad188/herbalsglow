@php
    $assets = $assets_url ?? asset('theme5') . '/';
    $Site = $setting ?? null;
    $faviconPath = trim((string) ($setting->logo1 ?? $setting->logo ?? ''));
    $faviconUrl = $faviconPath !== '' ? img_url($faviconPath) : ($assets . 'images/logo/logo-mark.png');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if(!empty($meta_file) && view()->exists($meta_file))
        @include($meta_file)
    @else
        @include('meta.default')
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Inter+Tight:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ $assets }}css/style.css?v={{ @filemtime(public_path('theme5/css/style.css')) ?: '1' }}">
    <link rel="stylesheet" href="{{ $assets }}css/product.css?v={{ @filemtime(public_path('theme5/css/product.css')) ?: '1' }}">
    <link rel="stylesheet" href="{{ $assets }}css/responsive.css?v={{ @filemtime(public_path('theme5/css/responsive.css')) ?: '1' }}">
    <link rel="stylesheet" href="{{ $assets }}css/storefront.css?v={{ @filemtime(public_path('theme5/css/storefront.css')) ?: '1' }}">
    <link rel="icon" href="{{ $faviconUrl }}">
</head>
<body class="@yield('body_class', 'page-home')">
    <script src="{{ $assets }}js/icons.js"></script>
    @include('theme5.header')
    <main>
        @yield('content')
    </main>
    @include('theme5.footer')
    <script src="{{ $assets }}js/main.js?v={{ @filemtime(public_path('theme5/js/main.js')) ?: '1' }}"></script>
    <script src="{{ $assets }}js/storefront.js?v={{ @filemtime(public_path('theme5/js/storefront.js')) ?: '1' }}"></script>
    @stack('scripts')
</body>
</html>
