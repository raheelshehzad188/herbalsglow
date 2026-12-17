@php
    $shopUrl = url('/shop');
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
    $slides = collect($Slider ?? []);
    $brands = \App\Models\Admins\Brand::query()->where('status', 1)->orderBy('id')->get();
    $h1b1Img = storefront_img(theme_setting('home1.banner1_image', ''), $t4 . '/syle-bg-one.webp');
    $h1b2Img = storefront_img(theme_setting('home1.banner2_image', ''), $t4 . '/style-bg-two.webp');
    $h1b1Sub = theme_setting('home1.banner1_subtitle', 'NEW STYLE');
    $h1b1Title = theme_setting('home1.banner1_title', 'Get 65% Offer & Make New Fusion.');
    $h1b1Btn = theme_setting('home1.banner1_button', 'Shop Now');
    $h1b1Url = theme_setting('home1.banner1_url', $shopUrl) ?: $shopUrl;
    $h1b2Sub = theme_setting('home1.banner2_subtitle', 'Mega OFFER');
    $h1b2Title = theme_setting('home1.banner2_title', 'Make your New Styles with Our Products');
    $h1b2Btn = theme_setting('home1.banner2_button', 'Shop Now');
    $h1b2Url = theme_setting('home1.banner2_url', $shopUrl) ?: $shopUrl;
    if (is_string($h1b1Url) && strlen($h1b1Url) && $h1b1Url[0] === '/') { $h1b1Url = url($h1b1Url); }
    if (is_string($h1b2Url) && strlen($h1b2Url) && $h1b2Url[0] === '/') { $h1b2Url = url($h1b2Url); }
    $h1ViewAll = theme_setting('home1.view_all', 'View All');
    $h1CatsTitle = theme_setting('home1.categories_title', 'Our Categories');
    $h1BrandsTitle = theme_setting('home1.brands_title', 'Brand of Products');
    $h1ArrivalsTitle = theme_setting('home1.arrivals_title', 'NEW ARRIVALS');
    $h1FlashTitle = theme_setting('home1.flash_title', 'Flash Sale');
    $h1TopTitle = theme_setting('home1.topselling_title', 'Top Selling Products');
    $h1WeeklyTitle = theme_setting('home1.weekly_title', 'Best Sell in this Week');
    $h1BestTitle = theme_setting('home1.best_title', 'Flash Sale');
@endphp

@if(theme_setting('hero.enabled', true))
<section id="hero" class="hero">
    <div class="swiper hero-swiper">
        <div class="swiper-wrapper hero-wrapper">
            @forelse($slides as $i => $slide)
                @php
                    $slideClass = ['hero-slider-one', 'hero-slider-two', 'hero-slider-three'][$i % 3];
                    $bg = storefront_img($slide->slider_image ?? $slide->image ?? '', $t4 . '/hero-slider-one.webp');
                @endphp
                <div class="swiper-slide {{ $slideClass }}" style="background-image:url('{{ $bg }}');background-size:cover;background-position:center;">
                    <div class="container">
                        <div class="col-lg-6">
                            <div class="wrapper-section" data-aos="fade-up">
                                <div class="wrapper-info">
                                    <h5 class="wrapper-subtitle">{!! $slide->heading ?? 'UP TO <span class="wrapper-inner-title">70%</span> OFF' !!}</h5>
                                    <h1 class="wrapper-details">{{ $slide->p ?? 'Fashion Collection Summer Sale' }}</h1>
                                    @if(theme_setting('hero.show_button', true))
                                    <a href="{{ $slide->image_url ?: $shopUrl }}" class="shop-btn">{{ $slide->button ?: 'Shop Now' }}</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                @foreach(['hero-slider-one','hero-slider-two','hero-slider-three'] as $cls)
                <div class="swiper-slide {{ $cls }}">
                    <div class="container">
                        <div class="col-lg-6">
                            <div class="wrapper-section" data-aos="fade-up">
                                <div class="wrapper-info">
                                    <h5 class="wrapper-subtitle">UP TO <span class="wrapper-inner-title">70%</span> OFF</h5>
                                    <h1 class="wrapper-details">Fashion Collection Summer Sale</h1>
                                    @if(theme_setting('hero.show_button', true))
                                    <a href="{{ $shopUrl }}" class="shop-btn">Shop Now</a>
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

<section class="product fashion-style">
    <div class="container">
        <div class="style-section">
            <div class="row gy-4 gx-5 gy-lg-0">
                <div class="col-lg-6">
                    <div class="product-wrapper wrapper-one" data-aos="fade-right" style="background-image:url('{{ $h1b1Img }}');background-size:cover;background-position:center;background-repeat:no-repeat;">
                        <div class="wrapper-info">
                            <span class="wrapper-subtitle">{{ $h1b1Sub }}</span>
                            <h4 class="wrapper-details">{!! nl2br(e($h1b1Title)) !!}</h4>
                            <a href="{{ $h1b1Url }}" class="shop-btn">{{ $h1b1Btn }}</a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="product-wrapper wrapper-two" data-aos="fade-up" style="background-image:url('{{ $h1b2Img }}');background-size:cover;background-position:center;background-repeat:no-repeat;">
                        <div class="wrapper-info">
                            <span class="wrapper-subtitle">{{ $h1b2Sub }}</span>
                            <h4 class="wrapper-details">{!! nl2br(e($h1b2Title)) !!}</h4>
                            <a href="{{ $h1b2Url }}" class="shop-btn">{{ $h1b2Btn }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@if(theme_setting('homepage.show_featured', true) && $arrivals->count())
<section class="product arrival">
    <div class="container">
        <div class="section-title">
            <h5>{{ $h1ArrivalsTitle }}</h5>
            <a href="{{ $shopUrl }}" class="view">{{ $h1ViewAll }}</a>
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

<section class="product brand" data-aos="fade-up">
    <div class="container">
        <div class="section-title">
            <h5>{{ $h1BrandsTitle }}</h5>
            <a href="{{ $shopUrl }}" class="view">{{ $h1ViewAll }}</a>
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
                @for($i = 1; $i <= 12; $i++)
                <div class="product-wrapper">
                    <div class="wrapper-img">
                        <a href="{{ $shopUrl }}"><img src="{{ $t4 }}/brand-img-{{ $i }}.webp" alt="brand"></a>
                    </div>
                </div>
                @endfor
            @endif
        </div>
    </div>
</section>

@if(theme_setting('homepage.show_sale', true))
<section class="product flash-sale">
    <div class="container">
        <div class="section-title">
            <h5>{{ $h1FlashTitle }}</h5>
            <div class="countdown-section">
                <div class="countdown-items"><span id="day" class="number">0</span><span class="text">Days</span></div>
                <div class="countdown-items"><span id="hour" class="number">0</span><span class="text">Hours</span></div>
                <div class="countdown-items"><span id="minute" class="number">0</span><span class="text">Minutes</span></div>
                <div class="countdown-items"><span id="second" class="number">0</span><span class="text">seconds</span></div>
            </div>
            <a href="{{ $shopUrl }}" class="view">{{ $h1ViewAll }}</a>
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
            <h5>{{ $h1TopTitle }}</h5>
            <a href="{{ $shopUrl }}" class="view">{{ $h1ViewAll }}</a>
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
            <h5>{{ $h1WeeklyTitle }}</h5>
            <a href="{{ $shopUrl }}" class="view">{{ $h1ViewAll }}</a>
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
        <div class="style-section">
            <div class="row gy-4 gx-5 gy-lg-0">
                <div class="col-lg-6">
                    <div class="product-wrapper wrapper-one" data-aos="fade-right" style="background-image:url('{{ $h1b1Img }}');background-size:cover;background-position:center;background-repeat:no-repeat;">
                        <div class="wrapper-info">
                            <span class="wrapper-subtitle">{{ $h1b1Sub }}</span>
                            <h4 class="wrapper-details">{!! nl2br(e($h1b1Title)) !!}</h4>
                            <a href="{{ $h1b1Url }}" class="shop-btn">{{ $h1b1Btn }}</a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="product-wrapper wrapper-two" data-aos="fade-up" style="background-image:url('{{ $h1b2Img }}');background-size:cover;background-position:center;background-repeat:no-repeat;">
                        <div class="wrapper-info">
                            <span class="wrapper-subtitle">{{ $h1b2Sub }}</span>
                            <h4 class="wrapper-details">{!! nl2br(e($h1b2Title)) !!}</h4>
                            <a href="{{ $h1b2Url }}" class="shop-btn">{{ $h1b2Btn }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="product best-product">
    <div class="container">
        <div class="section-title">
            <h5>{{ $h1BestTitle }}</h5>
            <a href="{{ $shopUrl }}" class="view">{{ $h1ViewAll }}</a>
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
