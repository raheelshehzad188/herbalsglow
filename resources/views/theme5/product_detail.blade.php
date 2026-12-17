@extends($layout)
@section('body_class', 'page-product')
@section('content')
@php
    $item = $item ?? ($product[0] ?? null);
    $assets = $assets_url ?? asset('theme5') . '/';
    $sale = intval($item->selling_price ?? 0);
    $deal = intval($item->discount_price ?? 0);
    $price = $deal > 0 ? $deal : $sale;
    $off = ($sale > $deal && $deal > 0) ? (int) round((($sale - $deal) / $sale) * 100) : 0;
    $slug = (string) ($item->slug ?? '');
    $isApple = strpos($slug, 'apple-hair-color') !== false;
    $reviews = collect($reviews ?? $rating ?? [])->filter(function ($row) {
        return is_object($row) && isset($row->review);
    })->values();
    $reviewCount = (int) ($rcount ?? $reviews->count());
    $ratingAvg = (float) ($rate ?? 0);
    if ($ratingAvg <= 0 && $reviews->isNotEmpty()) {
        $ratingAvg = round((float) $reviews->avg('rate'), 1);
    }
    $rating = $ratingAvg > 0 ? $ratingAvg : 0;
    $mainImage = storefront_img($item->image_one ?? '');
    $gallery = [];
    if ($mainImage !== '') {
        $gallery[] = ['thumb' => $mainImage, 'full' => $mainImage, 'alt' => $item->product_name ?? ''];
    }
    foreach (($Galleries ?? collect()) as $shot) {
        $url = storefront_img($shot->photo ?? '');
        if ($url === '' || $url === $mainImage) {
            continue;
        }
        $gallery[] = ['thumb' => $url, 'full' => $url, 'alt' => $item->product_name ?? ''];
    }
    if (!$gallery) {
        $gallery[] = ['thumb' => $mainImage, 'full' => $mainImage, 'alt' => $item->product_name ?? ''];
    }
    $shades = collect($productShades ?? []);
    $showOriginalBadge = (int) ($item->show_original_badge ?? 0) === 1;
    $beforeImage = storefront_img($item->before_image ?? '');
    $afterImage = storefront_img($item->after_image ?? '');
    $plain = function ($value) {
        $text = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $text));
    };
    $tagline = $plain($item->short_discriiption ?? '');
    $metaDescription = $plain($meta->sdescription ?? '');
    $tagKey = mb_strtolower($tagline);
    $metaKey = mb_strtolower($metaDescription);
    if ($metaKey !== '' && $tagKey !== '' && ($metaKey === $tagKey || str_contains($tagKey, $metaKey) || str_contains($metaKey, $tagKey))) {
        $metaDescription = '';
    }
    $descriptionHtml = pdp_safe_html($item->product_details ?? '');
    $howToUse = pdp_safe_html($item->add_info ?? '');
    $pdpFeatures = is_array($item->pdp_features ?? null) ? $item->pdp_features : [];
    if (is_string($item->pdp_features ?? null)) {
        $pdpFeatures = json_decode($item->pdp_features, true) ?: [];
    }
    $pdpFeatures = collect($pdpFeatures)->filter(function ($row) {
        return is_array($row) && trim((string) ($row['title'] ?? '')) !== '';
    })->values();
    $productFaqs = collect($faq ?? [])->filter(function ($row) {
        $q = trim((string) ($row->question ?? $row->ques ?? ''));
        return $q !== '';
    })->values();
    $pdpBenefits = is_array($item->pdp_benefits ?? null) ? $item->pdp_benefits : [];
    if (is_string($item->pdp_benefits ?? null)) {
        $pdpBenefits = json_decode($item->pdp_benefits, true) ?: [];
    }
    $pdpBenefits = collect($pdpBenefits)->filter(function ($row) {
        return is_array($row) && (trim((string) ($row['title'] ?? '')) !== '' || trim((string) ($row['text'] ?? '')) !== '');
    })->values();
    $pdpIngredients = is_array($item->pdp_ingredients ?? null) ? $item->pdp_ingredients : [];
    if (is_string($item->pdp_ingredients ?? null)) {
        $pdpIngredients = json_decode($item->pdp_ingredients, true) ?: [];
    }
    $pdpIngredients = collect($pdpIngredients)->filter(function ($row) {
        return is_array($row) && (trim((string) ($row['title'] ?? '')) !== '' || trim((string) ($row['text'] ?? '')) !== '');
    })->values();
@endphp
<nav class="breadcrumbs container" aria-label="Breadcrumb">
    <ol>
        <li><a href="{{ url('/') }}">Home</a></li>
        <li><a href="{{ !empty($cate) ? category_url($cate) : url('/shop') }}">{{ $cate->name ?? 'Hair Colors' }}</a></li>
        <li aria-current="page">{{ $item->product_name ?? 'Product' }}</li>
    </ol>
</nav>

<section class="pdp container" aria-label="Product details" data-pdp data-product-id="{{ $item->id }}">
    <div class="gallery">
        <div class="gallery__thumbs" id="galleryThumbs" role="group" aria-label="Product images">
            @foreach($gallery as $index => $shot)
                <button class="gallery__thumb {{ $index === 0 ? 'is-active' : '' }}" type="button" data-full="{{ $shot['full'] }}" data-alt="{{ $shot['alt'] }}" aria-label="View image {{ $index + 1 }}" aria-pressed="{{ $index === 0 ? 'true' : 'false' }}">
                    <img src="{{ $shot['thumb'] }}" alt="" width="288" height="288">
                </button>
            @endforeach
        </div>
        <div class="gallery__main gallery__main--contain" id="galleryMain">
            <img id="galleryImage" src="{{ $gallery[0]['full'] }}" alt="{{ $gallery[0]['alt'] }}" width="1400" height="1480">
            @if($showOriginalBadge)
                <img class="gallery__badge" src="{{ $assets }}images/icons/original-badge.png" alt="100% Original" width="280" height="280">
            @endif
        </div>
    </div>

    <div class="info">
        <div class="info__top">
            @if(!empty($item->Featured))
                <span class="badge-bestseller" id="productBadge">Bestseller</span>
            @endif
            <a class="info__wish" href="{{ url('/wishlist/'.$item->id) }}" aria-label="Add to wishlist">
                <svg class="icon" aria-hidden="true"><use href="#i-heart"></use></svg>
            </a>
        </div>
        <p class="info__brand">{{ $brandName ?? 'HAIR COLORS' }}</p>
        <h1 class="info__title">{{ $item->product_name }}</h1>
        @if($tagline !== '')
            <p class="info__tagline">{{ $tagline }}</p>
        @endif
        <div class="info__rating">
            <span class="stars stars--lg" style="--rating:{{ $rating }}" role="img" aria-label="Rated {{ $rating }} out of 5"></span>
            <a href="#reviews" data-open-tab="reviews"><span>({{ $reviewCount }} Customer Review{{ $reviewCount === 1 ? '' : 's' }})</span></a>
        </div>
        <div class="info__price">
            <strong>Rs. {{ number_format($price) }}</strong>
            @if($off > 0)
                <del>Rs. {{ number_format($sale) }}</del>
                <span>{{ $off }}% OFF</span>
            @endif
        </div>
        <div class="info__meta">
            <span class="in-stock"><svg class="icon" aria-hidden="true"><use href="#i-circle-check"></use></svg>In Stock</span>
            <span class="free-delivery"><svg class="icon" aria-hidden="true"><use href="#i-truck"></use></svg>Free Delivery All Over Pakistan</span>
        </div>
        @if($metaDescription !== '')
            <div class="info__desc">{{ $metaDescription }}</div>
        @endif
        @if($pdpFeatures->isNotEmpty())
        <ul class="features">
            @foreach($pdpFeatures as $feat)
                @php $featImg = storefront_img($feat['image'] ?? ''); @endphp
                <li>
                    @if($featImg !== '')
                        <img src="{{ $featImg }}" alt="" width="208" height="208">
                    @endif
                    {{ $feat['title'] }}
                </li>
            @endforeach
        </ul>
        @endif
    </div>

    <aside class="buybox" aria-label="{{ $shades->isNotEmpty() ? 'Choose shade and buy' : 'Buy' }}">
        @if($shades->isNotEmpty())
        <div class="buybox__head">
            <h2>Choose Your Shade</h2>
            <button type="button" data-shade-chart>View Shade Chart <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg></button>
        </div>
        <div class="swatches" id="shadeOptions" role="radiogroup" aria-label="Hair shade">
            @foreach($shades as $shade)
                @php
                    $shadeImg = storefront_img($shade->image ?? '');
                    $shadeCode = $shade->color_code ?: '#4b2818';
                @endphp
                <button class="swatch" type="button" role="radio" data-shade="{{ \Illuminate\Support\Str::slug($shade->name) }}">
                    @if($shadeImg !== '')
                        <img src="{{ $shadeImg }}" alt="" width="260" height="232">
                    @else
                        <span class="swatch__color" style="background:{{ $shadeCode }}"></span>
                    @endif
                    <span>{{ $shade->name }}</span>
                </button>
            @endforeach
        </div>
        @endif
        <div class="buybox__row">
            <div class="qty" role="group" aria-label="Quantity">
                <button type="button" id="qtyMinus" aria-label="Decrease quantity"><svg class="icon" aria-hidden="true"><use href="#i-minus"></use></svg></button>
                <input type="number" id="qtyInput" value="1" min="1" max="20" inputmode="numeric" aria-label="Quantity">
                <button type="button" id="qtyPlus" aria-label="Increase quantity"><svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg></button>
            </div>
            <button class="btn btn--primary buybox__add" type="button" id="addToCart">
                <svg class="icon" aria-hidden="true"><use href="#i-shopping-cart"></use></svg>Add to Cart
            </button>
        </div>
        <button class="btn btn--buy" type="button" id="buyNow">
            <svg class="icon" aria-hidden="true"><use href="#i-truck"></use></svg>Buy Now (Cash on Delivery)
        </button>
        <ul class="assurances">
            <li><svg class="icon" aria-hidden="true"><use href="#i-hand-coins"></use></svg>Cash on Delivery</li>
            <li><svg class="icon" aria-hidden="true"><use href="#i-refresh-cw"></use></svg>7 Days Easy Returns</li>
            <li><svg class="icon" aria-hidden="true"><use href="#i-shield-check"></use></svg>100% Original Products</li>
            <li><svg class="icon" aria-hidden="true"><use href="#i-truck"></use></svg>Fast Delivery</li>
        </ul>
    </aside>
</section>

@if($isApple)
<section class="salon">
    <div class="salon__promo">
        <img class="salon__image" src="{{ $assets }}images/banners/salon-banner.webp" alt="Woman with long glossy brown hair" width="2000" height="473" loading="lazy">
        <h2 class="salon__title">Salon Like<br>Hair Color<br>at Home</h2>
        <ul class="salon__benefits">
            <li><svg class="icon" aria-hidden="true"><use href="#i-circle-check"></use></svg>Rich &amp; Vibrant Color</li>
            <li><svg class="icon" aria-hidden="true"><use href="#i-circle-check"></use></svg>100% Grey Coverage</li>
            <li><svg class="icon" aria-hidden="true"><use href="#i-circle-check"></use></svg>Soft &amp; Shiny Hair</li>
            <li><svg class="icon" aria-hidden="true"><use href="#i-circle-check"></use></svg>Natural Looking Results</li>
        </ul>
    </div>
    <ul class="ingredients">
        <li><img src="{{ $assets }}images/ingredients/apple-extract.webp" alt="" width="352" height="352" loading="lazy"><strong>Apple Extract</strong>Nourishes Hair</li>
        <li><img src="{{ $assets }}images/ingredients/argan-oil.webp" alt="" width="352" height="352" loading="lazy"><strong>Argan Oil</strong>Adds Shine</li>
        <li><img src="{{ $assets }}images/ingredients/keratin.webp" alt="" width="352" height="352" loading="lazy"><strong>Keratin</strong>Strengthens Hair</li>
        <li><img src="{{ $assets }}images/ingredients/olive-oil.webp" alt="" width="352" height="352" loading="lazy"><strong>Olive Oil</strong>Moisturizes</li>
        <li><img src="{{ $assets }}images/ingredients/vitamin-e.webp" alt="" width="352" height="352" loading="lazy"><strong>Vitamin E</strong>Repairs Damage</li>
    </ul>
</section>
@endif

<section class="details container" id="details">
    <div class="details__tabs" role="tablist" aria-label="Product information">
        <button class="details__tab is-active" type="button" role="tab" id="tab-description" aria-controls="panel-description" aria-selected="true">Description</button>
        <button class="details__tab" type="button" role="tab" id="tab-how-to-use" aria-controls="panel-how-to-use" aria-selected="false" tabindex="-1">How to Use</button>
        @if($pdpIngredients->isNotEmpty())
        <button class="details__tab" type="button" role="tab" id="tab-ingredients" aria-controls="panel-ingredients" aria-selected="false" tabindex="-1">Ingredients</button>
        @endif
        @if($pdpBenefits->isNotEmpty())
        <button class="details__tab" type="button" role="tab" id="tab-benefits" aria-controls="panel-benefits" aria-selected="false" tabindex="-1">Benefits</button>
        @endif
        <button class="details__tab" type="button" role="tab" id="tab-reviews" aria-controls="panel-reviews" aria-selected="false" tabindex="-1">Reviews ({{ $reviewCount }})</button>
        <button class="details__tab" type="button" role="tab" id="tab-faqs" aria-controls="panel-faqs" aria-selected="false" tabindex="-1">FAQs @if($productFaqs->isNotEmpty())({{ $productFaqs->count() }})@endif</button>
    </div>

    <div class="details__panel panel-description is-active" role="tabpanel" id="panel-description" aria-labelledby="tab-description">
        <div class="desc-col">
            @if($descriptionHtml !== '')
                <div class="desc-html">{!! $descriptionHtml !!}</div>
            @else
                <p>{{ $tagline }}</p>
            @endif
            @if($isApple)
            <ul class="ticks">
                <li>1000 ML large pack – perfect for long hair or multiple uses</li>
                <li>100% grey coverage</li>
                <li>Long lasting and vibrant color</li>
                <li>Makes hair shiny, smooth and healthy</li>
                <li>Ammonia free and gentle formula</li>
                <li>Suitable for all hair types</li>
            </ul>
            @endif
        </div>
        @if($beforeImage !== '' && $afterImage !== '')
        <div class="desc-col">
            <h2>Before &amp; After Results</h2>
            <div class="compare">
                <figure>
                    <img src="{{ $beforeImage }}" alt="Before" width="648" height="880" loading="lazy">
                    <figcaption>Before</figcaption>
                </figure>
                <figure>
                    <img src="{{ $afterImage }}" alt="After" width="648" height="880" loading="lazy">
                    <figcaption>After</figcaption>
                </figure>
            </div>
        </div>
        @endif
    </div>

    <div class="details__panel" role="tabpanel" id="panel-how-to-use" aria-labelledby="tab-how-to-use" hidden>
        @if($howToUse !== '')
            <div class="desc-html">{!! $howToUse !!}</div>
        @else
            <p class="details__note">How to use this product will appear here when added in admin (How to Use tab).</p>
        @endif
    </div>

    @if($pdpIngredients->isNotEmpty())
    <div class="details__panel" role="tabpanel" id="panel-ingredients" aria-labelledby="tab-ingredients" hidden>
        <ul class="ingredient-list">
            @foreach($pdpIngredients as $ing)
                @php $ingImg = storefront_img($ing['image'] ?? ''); @endphp
                <li>
                    @if($ingImg !== '')
                        <img src="{{ $ingImg }}" alt="" width="352" height="352" loading="lazy">
                    @endif
                    <div>
                        @if(trim((string) ($ing['title'] ?? '')) !== '')
                            <strong>{{ $ing['title'] }}</strong>
                        @endif
                        @if(trim((string) ($ing['text'] ?? '')) !== '')
                            <div class="desc-html">{!! pdp_safe_html($ing['text'] ?? '') !!}</div>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
    @endif
    @if($pdpBenefits->isNotEmpty())
    <div class="details__panel" role="tabpanel" id="panel-benefits" aria-labelledby="tab-benefits" hidden>
        <ul class="benefit-grid">
            @foreach($pdpBenefits as $ben)
                @php $benImg = storefront_img($ben['image'] ?? ''); @endphp
                <li>
                    @if($benImg !== '')
                        <img src="{{ $benImg }}" alt="" width="128" height="128" loading="lazy">
                    @endif
                    <div>
                        @if(trim((string) ($ben['title'] ?? '')) !== '')
                            <strong>{{ $ben['title'] }}</strong>
                        @endif
                        @if(trim((string) ($ben['text'] ?? '')) !== '')
                            <div class="desc-html">{!! pdp_safe_html($ben['text'] ?? '') !!}</div>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="details__panel" role="tabpanel" id="panel-reviews" aria-labelledby="tab-reviews" hidden>
        @if(session('message') || session('msg'))
            <p class="review-flash {{ (session('msg_type') === 'error') ? 'is-error' : '' }}">{{ session('message') ?: session('msg') }}</p>
        @endif
        <div class="review-summary">
            <strong>{{ $rating > 0 ? number_format($rating, 1) : '—' }}</strong>
            <span class="stars stars--lg" style="--rating:{{ $rating }}" aria-hidden="true"></span>
            <span>Based on {{ $reviewCount }} approved review{{ $reviewCount === 1 ? '' : 's' }}</span>
        </div>
        <div class="review-list">
            @forelse($reviews as $rev)
                <article class="review">
                    @php $revImg = trim((string) ($rev->image ?? '')); @endphp
                    @if($revImg !== '')
                        <img src="{{ storefront_img($revImg) }}" alt="" width="160" height="160" loading="lazy">
                    @else
                        <span class="review__avatar" aria-hidden="true">{{ strtoupper(substr($rev->name, 0, 1)) }}</span>
                    @endif
                    <div>
                        <h3>{{ $rev->name }}</h3>
                        @if(!empty($rev->city))
                            <p class="review__city">{{ $rev->city }}</p>
                        @endif
                        <span class="stars" style="--rating:{{ (int) $rev->rate }}" role="img" aria-label="Rated {{ (int) $rev->rate }} out of 5"></span>
                        <p class="review__text">"{{ $rev->review }}"</p>
                    </div>
                </article>
            @empty
                <p class="details__note">No reviews yet. Be the first to review this product.</p>
            @endforelse
        </div>

        <form class="review-form" method="post" action="{{ route('rating_submit') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="pid" value="{{ $item->id }}">
            <div class="review-form__head">
                <h3>Write a review</h3>
                <p>Share a photo and your experience. It appears here after admin approval.</p>
            </div>
            <div class="review-form__grid">
                <label>Your name
                    <input type="text" name="name" required maxlength="120" placeholder="e.g. Ayesha Khan" value="{{ old('name') }}">
                </label>
                <label>Email
                    <input type="email" name="email" required maxlength="191" placeholder="you@email.com" value="{{ old('email') }}">
                </label>
                <label>City
                    <input type="text" name="city" maxlength="120" placeholder="Lahore" value="{{ old('city') }}">
                </label>
                <label>Rating
                    <select name="rating" required>
                        <option value="5">★★★★★ Excellent</option>
                        <option value="4">★★★★☆ Good</option>
                        <option value="3">★★★☆☆ Average</option>
                        <option value="2">★★☆☆☆ Poor</option>
                        <option value="1">★☆☆☆☆ Bad</option>
                    </select>
                </label>
                <label class="review-form__full">Your review
                    <textarea name="review" required maxlength="2000" rows="5" placeholder="How was the color, coverage and delivery?">{{ old('review') }}</textarea>
                </label>
                <label class="review-form__full review-form__photo">Photo (optional)
                    <input type="file" name="reviewImage" accept="image/png,image/jpeg,image/webp,image/gif">
                    <small>JPG, PNG or WebP — max 4 MB</small>
                </label>
            </div>
            @error('review')
                <p class="review-flash is-error">{{ $message }}</p>
            @enderror
            <button class="btn btn--primary" type="submit">Submit review</button>
        </form>
    </div>

    <div class="details__panel" role="tabpanel" id="panel-faqs" aria-labelledby="tab-faqs" hidden>
        @forelse($productFaqs as $faqItem)
            @if($loop->first)
                <div class="faq faq--single" data-accordion>
            @endif
            <div class="faq__item">
                <h3><button class="faq__question" type="button" aria-expanded="false">{{ $faqItem->question ?? $faqItem->ques }}<svg class="icon" aria-hidden="true"><use href="#i-chevron-down"></use></svg></button></h3>
                <div class="faq__answer"><div>{!! $faqItem->answer ?? $faqItem->ans ?? '' !!}</div></div>
            </div>
            @if($loop->last)
                </div>
            @endif
        @empty
            <p class="details__note">Have a question about this product? Call us and we will be happy to help.</p>
        @endforelse
    </div>
</section>

@if(collect($rproducts ?? [])->isNotEmpty())
<section class="related container" aria-labelledby="relatedTitle">
    <h2 class="related__title" id="relatedTitle">Related Products</h2>
    <div class="related__grid">
        @foreach($rproducts as $v)
            @include('theme5.product_box', ['cardLayout' => 'row'])
        @endforeach
    </div>
</section>
@endif

@if($shades->isNotEmpty())
<dialog class="chart" id="shadeChart" aria-labelledby="shadeChartTitle">
    <div class="chart__head">
        <h2 id="shadeChartTitle">Shade Chart</h2>
        <button type="button" data-chart-close aria-label="Close shade chart"><svg class="icon" aria-hidden="true"><use href="#i-x"></use></svg></button>
    </div>
    <div class="chart__grid">
        @foreach($shades as $shade)
            @php
                $shadeImg = storefront_img($shade->image ?? '');
                $shadeCode = $shade->color_code ?: '#4b2818';
            @endphp
            <figure>
                @if($shadeImg !== '')
                    <img src="{{ $shadeImg }}" alt="" width="260" height="232" loading="lazy">
                @else
                    <span class="swatch__color" style="background:{{ $shadeCode }};display:block;aspect-ratio:65/58;border-radius:6px;"></span>
                @endif
                <figcaption>{{ $shade->name }}</figcaption>
            </figure>
        @endforeach
    </div>
</dialog>
@endif
@endsection
@push('scripts')
<script>
{!! @file_get_contents(public_path('theme5/js/product-page.js')) ?: '' !!}
</script>
@endpush
