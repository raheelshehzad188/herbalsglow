@extends($layout)
@section('body_class', 'page-home')
@section('content')
@php
    $assets = $assets_url ?? asset('theme5') . '/';
    $featured = collect($fproducts ?? []);
    $latestHome = collect($aproducts ?? []);
    if ($featured->isEmpty()) {
        $featured = $latestHome->isNotEmpty() ? $latestHome->take(12) : collect($products ?? [])->take(12);
    } elseif ($featured->count() < 12) {
        $seen = $featured->pluck('id')->filter()->all();
        $fill = $latestHome->reject(function ($p) use ($seen) {
            return in_array($p->id ?? null, $seen, true);
        })->take(12 - $featured->count());
        $featured = $featured->concat($fill)->values();
    } else {
        $featured = $featured->take(12);
    }
    $homeCategories = collect($categories ?? [])->where('status', 1)->take(6);
    $hs = function ($key, $default = '') {
        $val = theme_setting($key, $default);
        return ($val === null || $val === '') ? $default : $val;
    };
    $himg = function ($key, $file) {
        $fallback = 'theme5/images/' . ltrim($file, '/');
        $val = theme_setting($key, $fallback);
        $path = ($val === null || $val === '') ? $fallback : $val;
        return storefront_img($path);
    };
    $hurl = function ($key, $default = '/shop') {
        $val = trim((string) theme_setting($key, $default));
        if ($val === '') {
            $val = $default;
        }
        return preg_match('#^https?://#i', $val) ? $val : url($val);
    };
    try {
        $homeBrands = \App\Models\Admins\Brand::query()
            ->where(function ($q) {
                $q->where('status', 1)->orWhere('status', '1');
            })
            ->orderBy('name')
            ->get();
    } catch (\Throwable $e) {
        $homeBrands = collect();
    }
    $brandLogo = function ($brand) use ($assets) {
        $slug = strtolower(trim((string) ($brand->slug ?? '')));
        $bundled = $slug !== '' && is_file(public_path('theme5/images/brands/' . $slug . '.webp'))
            ? $assets . 'images/brands/' . $slug . '.webp'
            : '';
        $image = trim((string) ($brand->image ?? $brand->brand_logo ?? ''));
        if ($image !== '') {
            return storefront_img($image, $bundled);
        }
        return $bundled;
    };
    $reviewCards = [];
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('testimonials')) {
            $homeTestimonials = \App\Models\Admins\Testimonial::where('status', 1)
                ->orderBy('sort')
                ->orderBy('id')
                ->get();
            foreach ($homeTestimonials as $row) {
                $reviewCards[] = [
                    'name' => $row->name ?: 'Customer',
                    'city' => trim((string) ($row->city ?? '')),
                    'text' => trim((string) ($row->text ?? '')),
                    'stars' => max(1, min(5, (int) ($row->stars ?: 5))),
                    'image' => !empty($row->image) ? storefront_img($row->image) : '',
                ];
            }
            $reviewCards = array_slice($reviewCards, 0, 3);
        }
    } catch (\Throwable $e) {
        $reviewCards = [];
    }
    $homeFaqs = collect();
    try {
    if (\Illuminate\Support\Facades\Schema::hasTable('faq')) {
        $faqQuery = \Illuminate\Support\Facades\DB::table('faq')->where('status', 1);
        $storeId = \App\Support\CurrentStore::id();
        if ($storeId && \Illuminate\Support\Facades\Schema::hasColumn('faq', 'store_id')) {
            $faqQuery->where(function ($inner) use ($storeId) {
                $inner->where('store_id', $storeId)->orWhereNull('store_id');
            });
        }
        $homeFaqs = $faqQuery->orderBy('id')->limit(6)->get();
    }
    } catch (\Throwable $e) {
        $homeFaqs = collect();
    }
    if ($homeFaqs->isEmpty()) {
        $homeFaqs = collect([
            (object) ['question' => 'Are your products original?', 'answer' => 'Yes. Every product we sell is 100% original and sourced directly from authorised suppliers.'],
            (object) ['question' => 'How do I choose the right hair color shade?', 'answer' => 'Start with your skin tone and natural hair color, then pick a shade within two levels of it for the most natural result.'],
            (object) ['question' => 'Do you offer cash on delivery?', 'answer' => 'Yes. Cash on delivery is available all over Pakistan, so you pay only when you receive your order.'],
            (object) ['question' => 'Can I return or exchange a product?', 'answer' => 'Unused, sealed products can be returned or exchanged within 7 days of delivery.'],
            (object) ['question' => 'How long does delivery take?', 'answer' => 'Orders usually arrive within 2–5 working days, depending on your city.'],
            (object) ['question' => 'Do you have a physical store?', 'answer' => 'We sell online across Pakistan. Call us if you need help with your order.'],
        ]);
    }
@endphp
<section class="hero" id="heroSlider" aria-roledescription="carousel" aria-label="Featured promotions">
    <div class="hero__track">
        <article class="hero__slide is-active">
            <img src="{{ $himg('home.hero1_image', 'banners/hero-slide-1.webp') }}" alt="{{ $hs('home.hero1_title', 'Find Your Perfect Hair Color') }}" width="2400" height="879">
        </article>
        <article class="hero__slide hero__slide--alt" aria-hidden="true">
            <img src="{{ $himg('home.hero2_image', 'banners/hero-slide-2.webp') }}" alt="{{ $hs('home.hero2_title', 'Salon Like Hair Color at Home') }}" width="1564" height="576">
        </article>
        <button class="hero__arrow hero__arrow--prev" type="button" data-hero-prev aria-label="Previous slide"><svg class="icon" aria-hidden="true"><use href="#i-chevron-left"></use></svg></button>
        <button class="hero__arrow hero__arrow--next" type="button" data-hero-next aria-label="Next slide"><svg class="icon" aria-hidden="true"><use href="#i-chevron-right"></use></svg></button>
    </div>
    <ul class="hero__benefits">
        <li><svg class="icon" aria-hidden="true"><use href="#i-shield-check"></use></svg><span>{!! nl2br(e($hs('home.benefit1', "100% Original\nProducts"))) !!}</span></li>
        <li><svg class="icon" aria-hidden="true"><use href="#i-truck"></use></svg><span>{!! nl2br(e($hs('home.benefit2', "Free Delivery\nAll Over Pakistan"))) !!}</span></li>
        <li><svg class="icon" aria-hidden="true"><use href="#i-hand-coins"></use></svg><span>{!! nl2br(e($hs('home.benefit3', "Cash on Delivery\nPay When You Receive"))) !!}</span></li>
        <li><svg class="icon" aria-hidden="true"><use href="#i-package-check"></use></svg><span>{!! nl2br(e($hs('home.benefit4', "Easy Returns\nHassle Free"))) !!}</span></li>
    </ul>
</section>

<section class="section section--categories" id="categories">
    <div class="container">
        <div class="section__head">
            <h2 class="section__title">{{ $hs('home.categories_title', 'Shop by Category') }}</h2>
            <a class="section__link" href="{{ url('/categories') }}">{{ $hs('home.categories_link', 'View All') }} <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg></a>
        </div>
        <ul class="categories">
            @forelse($homeCategories as $category)
                <li><a class="category" href="{{ category_url($category) }}">
                    <img src="{{ storefront_img($category->image ?? '', $assets.'images/categories/hair-color-cream.webp') }}" alt="" width="300" height="300" loading="lazy">
                    <span>{{ $category->name }}</span>
                </a></li>
            @empty
                <li><a class="category" href="{{ url('/shop') }}"><img src="{{ $assets }}images/categories/hair-color-cream.webp" alt=""><span>Hair Color Cream</span></a></li>
                <li><a class="category" href="{{ url('/shop') }}"><img src="{{ $assets }}images/categories/hair-color-shampoo.webp" alt=""><span>Hair Color Shampoo</span></a></li>
                <li><a class="category" href="{{ url('/shop') }}"><img src="{{ $assets }}images/categories/hair-color-gel.webp" alt=""><span>Hair Color Gel</span></a></li>
            @endforelse
        </ul>
    </div>
</section>

<section class="promo">
    <img class="promo__image" src="{{ $himg('home.promo_image', 'banners/banner-confidence.webp') }}" alt="{{ $hs('home.promo_title', 'Your Color. Your Confidence.') }}" width="2400" height="414" loading="lazy">
    <div class="promo__content">
        <h2 class="promo__title">{!! nl2br(e($hs('home.promo_title', "Your Color.\nYour Confidence."))) !!}</h2>
        <p class="promo__text">{{ $hs('home.promo_text', 'Premium hair color products for a more beautiful you.') }}</p>
        <a class="btn btn--primary" href="{{ $hurl('home.promo_url', '/shop') }}">{{ $hs('home.promo_button', 'Explore Collection') }} <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg></a>
    </div>
</section>

<section class="section section--featured" id="featured">
    <div class="container">
        <div class="section__head">
            <h2 class="section__title">{{ $hs('home.featured_title', 'Featured Products') }}</h2>
            <div class="section__tools">
                <div class="tabs" role="group" aria-label="Filter products by category">
                    <button class="tabs__btn is-active" type="button" data-filter="all" aria-pressed="true">{{ $hs('home.tab_all', 'All Products') }}</button>
                    <button class="tabs__btn" type="button" data-filter="cream" aria-pressed="false">{{ $hs('home.tab_cream', 'Hair Color Cream') }}</button>
                    <button class="tabs__btn" type="button" data-filter="gel" aria-pressed="false">{{ $hs('home.tab_gel', 'Hair Color Gel') }}</button>
                    <button class="tabs__btn" type="button" data-filter="shampoo" aria-pressed="false">{{ $hs('home.tab_shampoo', 'Hair Color Shampoo') }}</button>
                </div>
                <div class="slider-nav" data-slider-nav="featured">
                    <button type="button" class="slider-nav__btn" data-slider-prev="featured" aria-label="Previous products"><svg class="icon" aria-hidden="true"><use href="#i-chevron-left"></use></svg></button>
                    <button type="button" class="slider-nav__btn" data-slider-next="featured" aria-label="Next products"><svg class="icon" aria-hidden="true"><use href="#i-chevron-right"></use></svg></button>
                </div>
            </div>
        </div>
        <div class="product-slider" data-slider="featured">
            <div class="product-grid product-grid--slider" id="featuredGrid">
                @forelse($featured as $v)
                    @include('theme5.product_box')
                @empty
                    <p class="product-grid__empty">No products yet. Add products in admin to fill this slider.</p>
                @endforelse
            </div>
        </div>
    </div>
</section>

@if(filter_var(theme_setting('home.brands_show', true), FILTER_VALIDATE_BOOLEAN))
<section class="section section--brands" id="brands">
    <div class="container">
        <div class="section__head">
            <h2 class="section__title">{{ $hs('home.brands_title', 'Shop by Brand') }}</h2>
            <div class="section__tools">
                <a class="section__link" href="{{ url('/brands') }}">{{ $hs('home.brands_link', 'View All') }} <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg></a>
                <div class="slider-nav" data-slider-nav="brands">
                    <button type="button" class="slider-nav__btn" data-slider-prev="brands" aria-label="Previous brands"><svg class="icon" aria-hidden="true"><use href="#i-chevron-left"></use></svg></button>
                    <button type="button" class="slider-nav__btn" data-slider-next="brands" aria-label="Next brands"><svg class="icon" aria-hidden="true"><use href="#i-chevron-right"></use></svg></button>
                </div>
            </div>
        </div>
        <div class="brand-slider" data-slider="brands">
            <ul class="brands brands--slider">
                @forelse($homeBrands as $brand)
                    @php
                        $logo = $brandLogo($brand);
                        $brandHref = !empty($brand->slug) ? url('/brand/' . $brand->slug) : url('/shop');
                    @endphp
                    <li><a class="brand" href="{{ $brandHref }}">
                        @if($logo !== '')
                            <img src="{{ $logo }}" alt="{{ $brand->name }}" width="368" height="212" loading="lazy">
                        @else
                            <span class="brand__name">{{ $brand->name }}</span>
                        @endif
                    </a></li>
                @empty
                    @foreach(['apple' => 'Apple', 'mokeru' => 'Mokeru', 'sardar-jee' => 'Sardar Jee', 'ing' => 'ING', 'lichen' => 'Lichen', 'yardlie' => 'Yardlie'] as $slug => $label)
                        <li><a class="brand" href="{{ url('/shop') }}"><img src="{{ $assets }}images/brands/{{ $slug }}.webp" alt="{{ $label }}" width="368" height="212" loading="lazy"></a></li>
                    @endforeach
                @endforelse
            </ul>
        </div>
    </div>
</section>
@endif

@if(filter_var(theme_setting('home.shades_show', true), FILTER_VALIDATE_BOOLEAN))
<section class="section section--shades" id="shades">
    <div class="container">
        <div class="section__head section__head--stacked">
            <div>
                <h2 class="section__title">{{ $hs('home.shades_title', 'Choose a Shade That Feels Like You') }}</h2>
                <p class="section__sub">{{ $hs('home.shades_text', 'Popular hair color shades for a naturally beautiful look.') }}</p>
            </div>
            <a class="section__link" href="{{ $hurl('home.shades_url', '/shop') }}">{{ $hs('home.shades_link', 'View All Shades') }} <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg></a>
        </div>
        <ul class="shades">
            @foreach([1, 2, 3, 4] as $n)
                <li><a class="shade" href="{{ $hurl('home.shade'.$n.'_url', '/shop') }}">
                    <img src="{{ $himg('home.shade'.$n.'_image', ['banners/hero-slide-1.webp','shades/natural-black-large.webp','shades/dark-brown-large.webp','shades/chocolate-brown-large.webp','shades/burgundy-large.webp'][$n]) }}" alt="{{ $hs('home.shade'.$n.'_name') }}">
                    <span class="shade__body"><strong>{{ $hs('home.shade'.$n.'_name') }}</strong><small>{{ $hs('home.shade'.$n.'_text') }}</small></span>
                </a></li>
            @endforeach
        </ul>
    </div>
</section>
@endif

<section class="guide" id="guide" style="--guide-model: url('{{ $himg('home.guide_image', 'banners/guide-model.webp') }}')">
    <div class="guide__intro">
        <h2 class="guide__title">{{ $hs('home.guide_title', 'How to Choose Your Hair Color?') }}</h2>
        <p>{{ $hs('home.guide_text', 'Simple tips to help you find the right shade for your skin tone and style.') }}</p>
        <a class="btn btn--primary" href="{{ $hurl('home.guide_url', '/faq') }}">{{ $hs('home.guide_button', 'Read Full Guide') }} <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg></a>
    </div>
    <div class="guide__model" role="img" aria-label="{{ $hs('home.guide_title') }}"></div>
    <ul class="guide__tips">
        <li><span class="ring"><svg class="icon" aria-hidden="true"><use href="#i-sun"></use></svg></span><div><strong>{{ $hs('home.tip1_title', 'Consider Your Skin Tone') }}</strong><p>{{ $hs('home.tip1_text', 'Choose shades that complement your complexion.') }}</p></div></li>
        <li><span class="ring"><svg class="icon" aria-hidden="true"><use href="#i-sparkles"></use></svg></span><div><strong>{{ $hs('home.tip2_title', 'Think About Your Style') }}</strong><p>{{ $hs('home.tip2_text', 'Natural or bold, pick what suits you.') }}</p></div></li>
        <li><span class="ring"><svg class="icon" aria-hidden="true"><use href="#i-package"></use></svg></span><div><strong>{{ $hs('home.tip3_title', 'Check Product Type') }}</strong><p>{{ $hs('home.tip3_text', 'Cream, gel or shampoo – select what works for you.') }}</p></div></li>
        <li><span class="ring"><svg class="icon" aria-hidden="true"><use href="#i-message-square-quote"></use></svg></span><div><strong>{{ $hs('home.tip4_title', 'Read Reviews') }}</strong><p>{{ $hs('home.tip4_text', 'See real customer experiences before buying.') }}</p></div></li>
    </ul>
</section>

@if(count($reviewCards))
<section class="section section--reviews" id="reviews">
    <div class="container">
        <div class="section__head">
            <h2 class="section__title">{{ $hs('home.reviews_title', 'What Our Customers Say') }}</h2>
            @php
                $reviewsAllUrl = trim((string) theme_setting('home.reviews_url', '/reviews'));
                if ($reviewsAllUrl === '' || $reviewsAllUrl === '/shop') {
                    $reviewsAllUrl = '/reviews';
                }
                $reviewsAllHref = preg_match('#^https?://#i', $reviewsAllUrl) ? $reviewsAllUrl : url($reviewsAllUrl);
            @endphp
            <a class="section__link" href="{{ $reviewsAllHref }}">{{ $hs('home.reviews_link', 'View All Reviews') }} <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg></a>
        </div>
        <div class="reviews">
            @foreach($reviewCards as $card)
                <article class="review">
                    @if($card['image'] !== '')
                        <img src="{{ $card['image'] }}" alt="" width="160" height="160" loading="lazy">
                    @else
                        <span class="review__avatar" aria-hidden="true">{{ strtoupper(mb_substr($card['name'], 0, 1)) }}</span>
                    @endif
                    <div>
                        <h3>{{ $card['name'] }}</h3>
                        @if($card['city'] !== '')
                            <p class="review__city">{{ $card['city'] }}</p>
                        @endif
                        <span class="stars" style="--rating:{{ $card['stars'] }}" role="img" aria-label="Rated {{ $card['stars'] }} out of 5"></span>
                        @if($card['text'] !== '')
                            <p class="review__text">"{{ $card['text'] }}"</p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="section section--faq" id="faq">
    <div class="container">
        <div class="section__head">
            <h2 class="section__title">{{ $hs('home.faq_title', 'Frequently Asked Questions') }}</h2>
            <a class="section__link" href="{{ $hurl('home.faq_url', '/faq') }}">{{ $hs('home.faq_link', 'View All FAQs') }} <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg></a>
        </div>
        <div class="faq" data-accordion>
            @foreach($homeFaqs as $item)
                @php
                    $answerHtml = (string) ($item->answer ?? '');
                    if ($answerHtml !== '' && strip_tags($answerHtml) === $answerHtml) {
                        $answerHtml = '<p>' . e($answerHtml) . '</p>';
                    }
                @endphp
                <div class="faq__item">
                    <h3><button class="faq__question" type="button" aria-expanded="false">{{ $item->question }}<svg class="icon" aria-hidden="true"><use href="#i-chevron-down"></use></svg></button></h3>
                    <div class="faq__answer"><div>{!! $answerHtml !!}</div></div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
