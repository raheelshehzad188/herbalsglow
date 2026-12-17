@php
    $assets = $assets_url ?? asset('theme5') . '/';
    $phone = $setting->phone ?? $setting->mobile ?? '0300 1819306';
    $phoneHref = preg_replace('/\D+/', '', $phone);
    $cartQty = \App\Helpers\Cart::qty();
    $path = trim(request()->path(), '/');
    $siteName = $setting->site_title ?? 'Hair Colors';
    $headerLogoPath = trim((string) ($setting->logo ?? ''));
    $headerLogoUrl = $headerLogoPath !== '' ? storefront_img($headerLogoPath) : '';
@endphp
<div class="topbar">
    <div class="container topbar__inner">
        <ul class="topbar__list">
            @foreach([
                ['i-truck', $setting->topbar_1 ?? '', 'Free Delivery Across Pakistan'],
                ['i-shield-check', $setting->topbar_2 ?? '', '100% Original Products'],
                ['i-package-open', $setting->topbar_3 ?? '', 'Cash on Delivery'],
            ] as [$icon, $saved, $fallback])
                @php $line = trim((string) $saved); if ($line === '') { $line = $fallback; } @endphp
                @if($line !== '')
                    <li><svg class="icon" aria-hidden="true"><use href="#{{ $icon }}"></use></svg>{{ $line }}</li>
                @endif
            @endforeach
        </ul>
        <a class="topbar__phone" href="tel:+{{ $phoneHref }}">
            <svg class="icon" aria-hidden="true"><use href="#i-phone"></use></svg>
            <span>Need Help?</span> {{ $phone }}
        </a>
    </div>
</div>
<header class="header" id="siteHeader">
    <div class="container header__inner">
        <button class="header__menu" type="button" data-nav-toggle aria-label="Open menu" aria-expanded="false" aria-controls="siteNav">
            <svg class="icon" aria-hidden="true"><use href="#i-menu"></use></svg>
        </button>
        <a class="logo {{ $headerLogoUrl ? 'logo--image' : '' }}" href="{{ url('/') }}" aria-label="{{ $siteName }} home">
            @if($headerLogoUrl)
                <img class="logo__img" src="{{ $headerLogoUrl }}" alt="{{ $siteName }}">
            @else
                <img class="logo__mark" src="{{ $assets }}images/logo/logo-mark.png" alt="" width="156" height="135">
                <span class="logo__text">
                    <span class="logo__word">HAIR</span>
                    <span class="logo__sub">COLORS</span>
                </span>
            @endif
        </a>
        <nav class="nav" id="siteNav" aria-label="Main">
            <div class="nav__head">
                <span>Menu</span>
                <button type="button" data-nav-close aria-label="Close menu">
                    <svg class="icon" aria-hidden="true"><use href="#i-x"></use></svg>
                </button>
            </div>
            <ul class="nav__list">
                @php $primaryItems = $nav_primary ?? (function_exists('nav_menu') ? nav_menu('primary') : collect()); @endphp
                @if($primaryItems->isNotEmpty())
                    @include('partials.nav-items', ['items' => $primaryItems, 'path' => $path])
                @else
                    <li><a class="{{ $path === '' ? 'is-active' : '' }}" href="{{ url('/') }}">Home</a></li>
                    <li><a class="{{ $path === 'shop' ? 'is-active' : '' }}" href="{{ url('/shop') }}">Shop</a></li>
                    <li><a href="{{ url('/collections') }}">Hair Colors</a></li>
                    <li><a href="{{ url('/#categories') }}">Hair Care</a></li>
                    <li><a href="{{ url('/about') }}">About</a></li>
                    <li><a href="{{ url('/contact') }}">Contact</a></li>
                    <li><a href="{{ url('/blogs') }}">Blog</a></li>
                @endif
            </ul>
        </nav>
        <form class="search" role="search" action="{{ url('/search') }}" onsubmit="if(this.q.value.trim()){ this.action='{{ url('/search') }}/'+encodeURIComponent(this.q.value.trim()); }">
            <input type="search" name="q" placeholder="Search for products..." aria-label="Search for products" value="{{ request('q') }}">
            <button type="submit" aria-label="Search">
                <svg class="icon" aria-hidden="true"><use href="#i-search"></use></svg>
            </button>
        </form>
        <div class="header__actions">
            <a class="action" href="{{ url('/login') }}">
                <svg class="icon" aria-hidden="true"><use href="#i-user"></use></svg>
                <span class="action__label">Account</span>
            </a>
            <a class="action" href="{{ url('/my_wishlist') }}">
                <span class="action__icon">
                    <svg class="icon" aria-hidden="true"><use href="#i-heart"></use></svg>
                </span>
                <span class="action__label">Wishlist</span>
            </a>
            <a class="action" href="{{ url('/cart') }}">
                <span class="action__icon">
                    <svg class="icon" aria-hidden="true"><use href="#i-shopping-cart"></use></svg>
                    <span class="action__count" data-cart-count>{{ $cartQty }}</span>
                </span>
                <span class="action__label">Cart</span>
            </a>
        </div>
    </div>
</header>
