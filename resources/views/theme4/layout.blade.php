<?php
use App\Models\Admins\Pages;
use App\Models\Admins\Setting;
use App\Helpers\Cart;

$Site = $setting ?? Setting::where(['id' => '1'])->first();
$homeLayout = storefront_home_layout($Site);
$bodyClass = in_array($homeLayout, [2, 3], true) ? 'body-two' : '';
$primary = theme_color($Site, 'primary', 4);
$navColor = theme_color($Site, 'navigation', 4);
if ($navColor === '#111111' || $navColor === '#111') {
    $navColor = 'rgba(174, 28, 154, 0.08)';
}
$btnColor = theme_color($Site, 'button', 4);
$assets = $assets_url ?? asset('theme4') . '/';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if(isset($meta_file) && $meta_file)
        @include($meta_file)
    @else
        @include('meta.default')
    @endif
    <link rel="icon" href="{{ storefront_img($Site->logo1 ?? '', $assets . 'assets/images/homepage-one/icon.png') }}">
    <link rel="stylesheet" href="{{ $assets }}css/swiper10-bundle.min.css">
    <link rel="stylesheet" href="{{ $assets }}css/bootstrap-5.3.2.min.css">
    <link rel="stylesheet" href="{{ $assets }}css/nouislider.min.css">
    <link rel="stylesheet" href="{{ $assets }}css/aos-3.0.0.css">
    <link rel="stylesheet" href="{{ $assets }}css/style.css">
    <link rel="stylesheet" href="{{ $assets }}css/theme-overrides.css?v=20260905c">
    <style>
        :root {
            --shopus-accent: {{ $primary }};
            --shopus-nav: {{ $navColor }};
            --shopus-btn: {{ $btnColor }};
        }
    </style>
    {!! $Site->head_scripts ?? '' !!}
    @include('theme3.partials.tracking-pixels')
</head>
<body class="{{ $bodyClass }}">
    @include('theme4.header')
    @yield('content')
    @include('theme4.footer')

    <script src="{{ $assets }}assets/js/jquery_3.7.1.min.js"></script>
    <script src="{{ $assets }}assets/js/bootstrap_5.3.2.bundle.min.js"></script>
    <script src="{{ $assets }}assets/js/nouislider.min.js"></script>
    <script src="{{ $assets }}assets/js/aos-3.0.0.js"></script>
    <script src="{{ $assets }}assets/js/swiper10-bundle.min.js"></script>
    <script src="{{ $assets }}assets/js/shopus.js"></script>
    <script>
        window._cartHoverTimer = null;
        window.openHeaderCart = function () {
            var cart = document.getElementById('headerCart');
            if (!cart) return;
            cart.classList.add('show-cart');
            clearTimeout(window._cartHoverTimer);
            window._cartHoverTimer = setTimeout(function () {
                cart.classList.remove('show-cart');
            }, 4500);
        };
        window.renderHeaderCart = function (cart) {
            var list = document.getElementById('headerCartItems');
            var sub = document.getElementById('headerCartSubtotal');
            if (!list || !cart) return;
            var items = cart.items || [];
            if (!items.length) {
                list.innerHTML = '<div class="wrapper header-cart-empty"><div class="wrapper-content" style="padding:1.2rem;"><h5 class="wrapper-title">Your cart is empty</h5></div></div>';
            } else {
                list.innerHTML = items.map(function (it) {
                    return '<div class="wrapper" data-id="'+it.id+'">' +
                        '<div class="wrapper-item">' +
                        '<div class="wrapper-img"><img src="'+it.image+'" alt=""></div>' +
                        '<div class="wrapper-content"><h5 class="wrapper-title">'+(it.name||'').substring(0,40)+'</h5>' +
                        '<div class="price"><p class="new-price">'+(it.price_fmt||'')+' × '+it.qty+'</p></div></div></div>' +
                        '<a href="'+(it.remove_url||('#') )+'" class="close-btn header-cart-remove" data-id="'+it.id+'" aria-label="Remove">' +
                        '<svg viewBox="0 0 10 10" fill="none" class="fill-current" xmlns="http://www.w3.org/2000/svg"><path d="M9.7 0.3C9.3 -0.1 8.7 -0.1 8.3 0.3L5 3.6L1.7 0.3C1.3 -0.1 0.7 -0.1 0.3 0.3C-0.1 0.7 -0.1 1.3 0.3 1.7L3.6 5L0.3 8.3C-0.1 8.7 -0.1 9.3 0.3 9.7C0.7 10.1 1.3 10.1 1.7 9.7L5 6.4L8.3 9.7C8.7 10.1 9.3 10.1 9.7 9.7C10.1 9.3 10.1 8.7 9.7 8.3L6.4 5L9.7 1.7C10.1 1.3 10.1 0.7 9.7 0.3Z"></path></svg></a></div>';
                }).join('');
            }
            if (sub) sub.textContent = cart.amount_fmt || '';
            document.querySelectorAll('.t4-cart-count').forEach(function (n) {
                n.textContent = cart.qty != null ? cart.qty : (items.length || 0);
            });
        };
        window.addToCart = function (productId, qty, buyNow) {
            qty = qty || 1;
            fetch('{{ url('/cart/add') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ id: productId, qty: qty })
            }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); })
            .then(function (res) {
                var data = res.data || {};
                if (data.cart) {
                    window.renderHeaderCart(data.cart);
                } else if (data.qty !== undefined) {
                    document.querySelectorAll('.t4-cart-count').forEach(function (n) { n.textContent = data.qty; });
                }
                if (buyNow) {
                    window.location.href = '{{ url('/checkout') }}';
                    return;
                }
                if (!res.ok) {
                    return;
                }
                window.openHeaderCart();
            }).catch(function () { /* silent */ });
        };
    </script>
    @stack('scripts')
</body>
</html>
