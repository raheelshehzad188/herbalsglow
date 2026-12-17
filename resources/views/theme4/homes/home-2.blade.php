@php
    $shopUrl = url('/shop');
    $t2 = asset('theme4/assets/images/homepage-two');
    $t4 = asset('theme4/assets/images/homepage-one');
    $featured = collect($fproducts ?? []);
    $arrivals = collect($aproducts ?? []);
    $sale = collect($onslaeproducts ?? []);
    $top = collect($mostviewproducts ?? []);
    $all = collect($products ?? []);
    if ($featured->isEmpty()) { $featured = $arrivals; }
    if ($arrivals->isEmpty()) { $arrivals = $all->take(8); }
    if ($sale->isEmpty()) { $sale = $arrivals->take(4); }
    if ($top->isEmpty()) { $top = $all->take(6); }
    $weekly = $sale->take(4);
    $flashGrid = $all->take(12);
    $cats = collect($featured_categories ?? []);
    if ($cats->isEmpty()) {
        $cats = collect($categories ?? [])->filter(function ($c) {
            return (int) ($c->status ?? 1) === 1;
        })->values();
    }
    $cats = $cats->filter(function ($c) {
        $slug = (string) ($c->slug ?? '');
        return $slug !== '' && $slug !== 'frontpage';
    })->values();
    $brands = \App\Models\Admins\Brand::query()->where('status', 1)->orderBy('id')->get();

    $absUrl = function ($url) use ($shopUrl) {
        $url = $url ?: $shopUrl;
        if (is_string($url) && strlen($url) && $url[0] === '/') {
            return url($url);
        }
        return $url;
    };

    $h2LeftImg = storefront_img(theme_setting('home2.hero_left_image', ''), $t2 . '/h-1.webp');
    $h2RightImg = storefront_img(theme_setting('home2.hero_right_image', ''), $t2 . '/h-2.webp');
    $h2LeftTitle = theme_setting('home2.hero_left_title', 'New Arrivals');
    $h2LeftSub = theme_setting('home2.hero_left_subtitle', 'Special Collection');
    $h2RightTitle = theme_setting('home2.hero_right_title', '30%');
    $h2RightSub = theme_setting('home2.hero_right_subtitle', 'Summer Sale');
    $h2Btn = theme_setting('home2.hero_button', 'Shop Now');
    $h2Url = $absUrl(theme_setting('home2.hero_url', $shopUrl));

    $heroTiles = [
        [
            'title' => theme_setting('home2.tile1_title', 'Floral Dresses'),
            'image' => storefront_img(theme_setting('home2.tile1_image', ''), $t2 . '/h-3.webp'),
            'button' => theme_setting('home2.tile1_button', 'Shop Now'),
            'url' => $absUrl(theme_setting('home2.tile1_url', $shopUrl)),
        ],
        [
            'title' => theme_setting('home2.tile2_title', 'Watch Collection'),
            'image' => storefront_img(theme_setting('home2.tile2_image', ''), $t2 . '/h-4.webp'),
            'button' => theme_setting('home2.tile2_button', 'Shop Now'),
            'url' => $absUrl(theme_setting('home2.tile2_url', $shopUrl)),
        ],
        [
            'title' => theme_setting('home2.tile3_title', 'Men’s Sneakers'),
            'image' => storefront_img(theme_setting('home2.tile3_image', ''), $t2 . '/h-5.webp'),
            'button' => theme_setting('home2.tile3_button', 'Shop Now'),
            'url' => $absUrl(theme_setting('home2.tile3_url', $shopUrl)),
        ],
    ];

    $h2CatsTitle = theme_setting('home2.categories_title', 'Our Categories');
    $h2BrandsTitle = theme_setting('home2.brands_title', 'Brand of Products');
    $h2ArrivalsTitle = theme_setting('home2.arrivals_title', 'NEW ARRIVALS');
    $h2FlashTitle = theme_setting('home2.flash_title', 'Flash Sale');
    $h2TopTitle = theme_setting('home2.topselling_title', 'Top Selling Products');
    $h2WeeklyTitle = theme_setting('home2.weekly_title', 'Best Sell in this Week');
    $h2BestTitle = theme_setting('home2.best_title', 'Best Products');
    $h2ViewAll = theme_setting('home2.view_all', 'View All');

    $h2PromoImg = storefront_img(theme_setting('home2.promo_image', ''), $t2 . '/discount-bg.webp');
    $h2PromoSub = theme_setting('home2.promo_subtitle', 'New Style');
    $h2PromoTitle = theme_setting('home2.promo_title', 'Get 65% Offer & Make New Fusion.');
    $h2PromoBtn = theme_setting('home2.promo_button', 'Shop Now');
    $h2PromoUrl = $absUrl(theme_setting('home2.promo_url', $shopUrl));
@endphp

@if(theme_setting('hero.enabled', true))
<section id="hero" class="hero hero-two">
    <div class="container">
        <div class="hero-section-two">
            <div class="row g-5">
                <div class="col-lg-7">
                    <div class="hero-left hero-wrapper-two" style="background-image:url('{{ $h2LeftImg }}');background-size:cover;background-position:center;background-repeat:no-repeat;">
                        <div class="wrapper-content">
                            <h1 class="wrapper-title">{!! nl2br(e($h2LeftTitle)) !!}</h1>
                            <h5 class="wrapper-details">{{ $h2LeftSub }}</h5>
                            @if(theme_setting('hero.show_button', true))
                            <a href="{{ $h2Url }}" class="shop-btn">{{ $h2Btn }}</a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="hero-right hero-wrapper-two" style="background-image:url('{{ $h2RightImg }}');background-size:cover;background-position:center;background-repeat:no-repeat;">
                        <div class="wrapper-content">
                            <h2 class="wrapper-title">{{ $h2RightTitle }}</h2>
                            <h5 class="wrapper-details">{{ $h2RightSub }}</h5>
                            @if(theme_setting('hero.show_button', true))
                            <a href="{{ $h2Url }}" class="shop-btn">{{ $h2Btn }}</a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="hero-category-section">
            <div class="row g-5">
                @foreach($heroTiles as $tile)
                <div class="col-lg-4">
                    <div class="hero-wrapper" style="background: url({{ $tile['image'] }}) no-repeat center / cover">
                        <div class="wrapper-content">
                            <h5 class="wrapper-details">{{ $tile['title'] }}</h5>
                            <a href="{{ $tile['url'] }}" class="shop-btn">{{ $tile['button'] }}</a>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
@endif

@if(theme_setting('homepage.show_featured', true) && $arrivals->count())
<section class="product arrival arrival-two">
    <div class="container">
        <div class="section-title">
            <h5>{{ $h2ArrivalsTitle }}</h5>
            <a href="{{ $shopUrl }}" class="view">{{ $h2ViewAll }}</a>
        </div>
        <div class="arrival-section">
            <div class="row g-5">
                @foreach($arrivals->take(8) as $v)
                <div class="col-lg-3 col-sm-6">
                    @include('theme4.product_box')
                </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
@endif

<section class="product brand-two" data-aos="fade-up">
    <div class="container">
        <div class="section-title">
            <h5>{{ $h2BrandsTitle }}</h5>
            <a href="{{ $shopUrl }}" class="view">{{ $h2ViewAll }}</a>
        </div>
        <div class="brand-section">
            @if($brands->count())
                @foreach($brands as $brand)
                <div class="product-wrapper">
                    <div class="wrapper-img">
                        <a href="{{ url('/brand/' . ($brand->slug ?: '')) }}">
                            @php $brandImg = trim((string) ($brand->image ?? $brand->brand_logo ?? '')); @endphp
                            @if($brandImg !== '')
                                <img src="{{ storefront_img($brandImg) }}" alt="{{ $brand->name }}">
                            @else
                                <span class="brand-name-fallback">{{ $brand->name }}</span>
                            @endif
                        </a>
                    </div>
                </div>
                @endforeach
            @else
                @for($i = 1; $i <= 8; $i++)
                <div class="product-wrapper">
                    <div class="wrapper-img">
                        <a href="{{ $shopUrl }}"><img src="{{ $t2 }}/brand-img-{{ $i }}.webp" alt="brand"></a>
                    </div>
                </div>
                @endfor
            @endif
        </div>
    </div>
</section>

<section class="product discount" data-aos="zoom-in">
    <div class="container">
        <div class="discount-section" style="background-image:url('{{ $h2PromoImg }}');background-size:cover;background-position:center;background-repeat:no-repeat;">
            <div class="section-content">
                <p class="subtitle">{{ $h2PromoSub }}</p>
                <h3 class="wrapper-title">{!! nl2br(e($h2PromoTitle)) !!}</h3>
                <a href="{{ $h2PromoUrl }}" class="shop-btn">{{ $h2PromoBtn }}</a>
            </div>
        </div>
    </div>
</section>

@if(theme_setting('homepage.show_sale', true))
<section class="product flash-sale flash-sale-two">
    <div class="container">
        <div class="section-title">
            <h5>{{ $h2FlashTitle }}</h5>
            <div class="countdown-section">
                <div class="countdown-items"><span id="day" class="number">0</span><span class="text">Days</span></div>
                <div class="countdown-items"><span id="hour" class="number">0</span><span class="text">Hours</span></div>
                <div class="countdown-items"><span id="minute" class="number">0</span><span class="text">Minutes</span></div>
                <div class="countdown-items"><span id="second" class="number">0</span><span class="text">seconds</span></div>
            </div>
            <a href="{{ $shopUrl }}" class="view">{{ $h2ViewAll }}</a>
        </div>
        <div class="flash-sale-section">
            <div class="row g-5">
                @foreach($sale->take(4) as $v)
                <div class="col-lg-3 col-md-6">
                    @include('theme4.product_box')
                </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
@endif

<section class="product top-selling">
    <div class="container">
        <div class="section-title">
            <h5>{{ $h2TopTitle }}</h5>
            <a href="{{ $shopUrl }}" class="view">{{ $h2ViewAll }}</a>
        </div>
        <div class="top-selling-section">
            <div class="row g-5">
                @foreach($top->take(6) as $v)
                <div class="col-lg-4 col-md-6">
                    @include('theme4.product_box')
                </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<section class="product weekly-sale weekly-sale-two">
    <div class="container">
        <div class="section-title">
            <h5>{{ $h2WeeklyTitle }}</h5>
            <a href="{{ $shopUrl }}" class="view">{{ $h2ViewAll }}</a>
        </div>
        <div class="weekly-sale-section">
            <div class="row g-5">
                @foreach($weekly as $v)
                <div class="col-lg-3 col-md-6">
                    @include('theme4.product_box')
                </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<section class="product best-product best-product-two">
    <div class="container">
        <div class="section-title">
            <h5>{{ $h2BestTitle }}</h5>
            <a href="{{ $shopUrl }}" class="view">{{ $h2ViewAll }}</a>
        </div>
        <div class="best-product-section">
            <div class="row g-4">
                @foreach($flashGrid as $v)
                <div class="col-xl-2 col-md-4">
                    @include('theme4.product_box')
                </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
