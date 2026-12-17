@php
    $shopUrl = url('/shop');
    $t2 = asset('theme4/assets/images/homepage-two');
    $t3 = asset('theme4/assets/images/homepage-three');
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
    $slides = collect($Slider ?? []);
    $brands = \App\Models\Admins\Brand::query()->where('status', 1)->orderBy('id')->get();

    $absUrl = function ($url) use ($shopUrl) {
        $url = $url ?: $shopUrl;
        if (is_string($url) && strlen($url) && $url[0] === '/') {
            return url($url);
        }
        return $url;
    };

    $h3HeroSub = theme_setting('home3.hero_subtitle', 'Classic Exclusive');
    $h3HeroTitle = theme_setting('home3.hero_title', 'Summer’s Collection');
    $h3HeroOffer = theme_setting('home3.hero_offer', 'Up to 40% OFF');
    $h3HeroBtn = theme_setting('home3.hero_button', 'Go Shopping');
    $h3HeroUrl = $absUrl(theme_setting('home3.hero_url', $shopUrl));
    $h3CatsTitle = theme_setting('home3.categories_title', 'Our Categories');
    $h3ArrivalsTitle = theme_setting('home3.arrivals_title', 'NEW ARRIVALS');
    $h3FlashTitle = theme_setting('home3.flash_title', 'Flash Sale');
    $h3TopTitle = theme_setting('home3.topselling_title', 'Top Selling Products');
    $h3WeeklyTitle = theme_setting('home3.weekly_title', 'Best Sell in this Week');
    $h3BestTitle = theme_setting('home3.best_title', 'Best Products');
    $h3ViewAll = theme_setting('home3.view_all', 'View All');

    $h3b1Img = storefront_img(theme_setting('home3.banner1_image', ''), $t3 . '/discount-img-1.webp');
    $h3b1Sub = theme_setting('home3.banner1_subtitle', 'New Style');
    $h3b1Title = theme_setting('home3.banner1_title', 'Get 65% Offer & Make New Fusion.');
    $h3b1Btn = theme_setting('home3.banner1_button', 'Shop Now');
    $h3b1Url = $absUrl(theme_setting('home3.banner1_url', $shopUrl));
    $h3b2Img = storefront_img(theme_setting('home3.banner2_image', ''), $t3 . '/discount-img-2.webp');
    $h3b2Sub = theme_setting('home3.banner2_subtitle', 'New Style');
    $h3b2Title = theme_setting('home3.banner2_title', 'Get 65% Offer & Make New Fusion.');
    $h3b2Btn = theme_setting('home3.banner2_button', 'Shop Now');
    $h3b2Url = $absUrl(theme_setting('home3.banner2_url', $shopUrl));
@endphp

@if(theme_setting('hero.enabled', true))
<section id="hero" class="hero hero-three">
    <div class="swiper hero-swiper">
        <div class="swiper-wrapper hero-wrapper">
            @php $slideClasses = ['hero-slider-one','hero-slider-two','hero-slider-three']; @endphp
            @forelse($slides as $i => $slide)
                <div class="swiper-slide {{ $slideClasses[$i % 3] }}">
                    <div class="container">
                        <div class="col-lg-6">
                            <div class="wrapper-section" data-aos="fade-up">
                                <div class="wrapper-info">
                                    <h5 class="wrapper-subtitle">{{ $slide->heading ?: $h3HeroSub }}</h5>
                                    <h1 class="wrapper-title">{{ $slide->p ?: $h3HeroTitle }}</h1>
                                    <h4 class="wrapper-details">{{ $h3HeroOffer }}</h4>
                                    @if(theme_setting('hero.show_button', true))
                                    <a href="{{ $slide->image_url ?: $h3HeroUrl }}" class="shop-btn">{{ $slide->button ?: $h3HeroBtn }}</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                @foreach($slideClasses as $cls)
                <div class="swiper-slide {{ $cls }}">
                    <div class="container">
                        <div class="col-lg-6">
                            <div class="wrapper-section">
                                <div class="wrapper-info">
                                    <h5 class="wrapper-subtitle">{{ $h3HeroSub }}</h5>
                                    <h1 class="wrapper-title">{{ $h3HeroTitle }}</h1>
                                    <h4 class="wrapper-details">{{ $h3HeroOffer }}</h4>
                                    @if(theme_setting('hero.show_button', true))
                                    <a href="{{ $h3HeroUrl }}" class="shop-btn">{{ $h3HeroBtn }}</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            @endforelse
        </div>
        <div class="swiper-pagination"></div>
    </div>
</section>
@endif

@if(theme_setting('homepage.show_featured', true) && $arrivals->count())
<section class="product arrival">
    <div class="container">
        <div class="section-title">
            <h5>{{ $h3ArrivalsTitle }}</h5>
            <a href="{{ $shopUrl }}" class="view">{{ $h3ViewAll }}</a>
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

<section class="product discount-two" data-aos="fade-right">
    <div class="container">
        <div class="discount-section discount-section-two">
            <div class="row g-5">
                <div class="col-lg-6">
                    <div class="section-content" style="background: url({{ $h3b1Img }}) no-repeat center / cover;">
                        <p class="subtitle">{{ $h3b1Sub }}</p>
                        <h3 class="wrapper-title">{!! nl2br(e($h3b1Title)) !!}</h3>
                        <a href="{{ $h3b1Url }}" class="shop-btn">{{ $h3b1Btn }}</a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="section-content" style="background: url({{ $h3b2Img }}) no-repeat center / cover;">
                        <p class="subtitle">{{ $h3b2Sub }}</p>
                        <h3 class="wrapper-title">{!! nl2br(e($h3b2Title)) !!}</h3>
                        <a href="{{ $h3b2Url }}" class="shop-btn">{{ $h3b2Btn }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@if(theme_setting('homepage.show_sale', true))
<section class="product flash-sale flash-sale-three">
    <div class="container">
        <div class="section-title">
            <h5>{{ $h3FlashTitle }}</h5>
            <div class="countdown-section">
                <div class="countdown-items"><span id="day" class="number">0</span><span class="text">Days</span></div>
                <div class="countdown-items"><span id="hour" class="number">0</span><span class="text">Hours</span></div>
                <div class="countdown-items"><span id="minute" class="number">0</span><span class="text">Minutes</span></div>
                <div class="countdown-items"><span id="second" class="number">0</span><span class="text">seconds</span></div>
            </div>
            <a href="{{ $shopUrl }}" class="view">{{ $h3ViewAll }}</a>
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
            <h5>{{ $h3TopTitle }}</h5>
            <a href="{{ $shopUrl }}" class="view">{{ $h3ViewAll }}</a>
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

<section class="product weekly-sale">
    <div class="container">
        <div class="section-title">
            <h5>{{ $h3WeeklyTitle }}</h5>
            <a href="{{ $shopUrl }}" class="view">{{ $h3ViewAll }}</a>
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

<section class="product best-product">
    <div class="container">
        <div class="section-title">
            <h5>{{ $h3BestTitle }}</h5>
            <a href="{{ $shopUrl }}" class="view">{{ $h3ViewAll }}</a>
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
