@extends($layout)
@section('content')
@php
    use App\Models\Admins\Gallerie;

    $listPrice = (float) ($item->selling_price ?? 0);
    $salePrice = (float) ($item->discount_price ?? 0);
    $finalPrice = ($salePrice > 0 && ($listPrice <= 0 || $salePrice < $listPrice)) ? $salePrice : ($listPrice > 0 ? $listPrice : $salePrice);
    $hasDiscount = $listPrice > $finalPrice && $finalPrice > 0;
    $discountPct = ($hasDiscount && $listPrice > 0) ? (int) round((($listPrice - $finalPrice) / $listPrice) * 100) : 0;

    $galleryItems = Gallerie::where('product_id', $item->id)->get();
    $galleryImages = collect([img_url($item->image_one)])
        ->merge($galleryItems->map(fn ($g) => img_url($g->photo)))
        ->filter()
        ->unique()
        ->values();

    $approvedReviews = $rating ?? collect();
    $reviewCount = (int) ($rcount ?? $approvedReviews->count());
    $avgRate = (float) ($rate ?? ($reviewCount ? $approvedReviews->avg('rate') : 0));
    $avgStars = max(0, min(5, (int) round($avgRate)));

    $catName = $cate->name ?? ($brandName ?? '');
    $shortText = strip_tags((string) ($item->short_discriiption ?? ''));
    if (strlen($shortText) > 160) {
        $shortText = substr($shortText, 0, 157) . '...';
    }

    $sizes = collect(preg_split('/\s*,\s*/', (string) ($item->size ?? '')))
        ->map(fn ($s) => trim($s))
        ->filter()
        ->values();

    $productTags = collect(preg_split('/\s*,\s*/', (string) ($item->tags ?? '')))
        ->map(fn ($tag) => trim(preg_replace('/\s+/', ' ', (string) $tag)))
        ->filter()
        ->unique(fn ($tag) => \Illuminate\Support\Str::slug($tag))
        ->values();
    $showTagsSetting = filter_var(theme_setting('products.show_tags', true), FILTER_VALIDATE_BOOLEAN);
    $showProductTags = $showTagsSetting && $productTags->count() > 0;

    $specs = collect(preg_split('/\s*,\s*/', (string) ($item->specification ?? '')))
        ->map(fn ($s) => trim($s))
        ->filter()
        ->values();

    $related = collect($rproducts ?? [])->filter(fn ($p) => (int) $p->id !== (int) $item->id)->values();
    if ($related->isEmpty()) {
        $related = collect($fproducts ?? [])->filter(fn ($p) => (int) $p->id !== (int) $item->id)->take(8)->values();
    }

    $qtyStock = (int) ($item->product_quantity ?? 0);
    $shareUrl = product_url($item);
@endphp

{{-- ── Product gallery + info ── --}}
<section class="product product-info">
    <div class="container">
        <div class="blog-bradcrum">
            <span><a href="{{ url('/') }}">Home</a></span>
            <span class="devider">/</span>
            @if(!empty($cate))
                <span><a href="{{ url('/category/' . ($cate->slug ?? '')) }}">{{ $cate->name }}</a></span>
                <span class="devider">/</span>
            @endif
            <span><a href="{{ $shareUrl }}">{{ $item->product_name }}</a></span>
        </div>

        <div class="product-info-section">
            <div class="row">
                {{-- Gallery --}}
                <div class="col-md-6">
                    <div class="product-info-img" data-aos="fade-right">
                        <div class="swiper product-top">
                            @if($discountPct > 0)
                                <div class="product-discount-content">
                                    <h4>-{{ $discountPct }}%</h4>
                                </div>
                            @endif
                            <div class="swiper-wrapper">
                                @foreach($galleryImages as $img)
                                    <div class="swiper-slide slider-top-img">
                                        <img src="{{ $img }}" alt="{{ $item->product_name }}">
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @if($galleryImages->count())
                            <div class="swiper product-bottom">
                                <div class="swiper-wrapper">
                                    @foreach($galleryImages as $img)
                                        <div class="swiper-slide slider-bottom-img">
                                            <img src="{{ $img }}" alt="{{ $item->product_name }}">
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Content --}}
            <div class="col-md-6">
                    <div class="product-info-content" data-aos="fade-left">
                        @if($catName)
                            <span class="wrapper-subtitle">{{ strtoupper($catName) }}</span>
                        @endif
                        <h5>{{ $item->product_name }}</h5>

                        <div class="ratings">
                            <span>
                                <svg width="75" height="15" viewBox="0 0 75 15" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    @for($i = 0; $i < 5; $i++)
                                        <path d="M{{ 7.5 + $i * 15 }} 0L{{ 9.18386 + $i * 15 }} 5.18237H{{ 14.6329 + $i * 15 }}L{{ 10.2245 + $i * 15 }} 8.38525L{{ 11.9084 + $i * 15 }} 13.5676L{{ 7.5 + $i * 15 }} 10.3647L{{ 3.09161 + $i * 15 }} 13.5676L{{ 4.77547 + $i * 15 }} 8.38525L{{ 0.367076 + $i * 15 }} 5.18237H{{ 5.81614 + $i * 15 }}L{{ 7.5 + $i * 15 }} 0Z" fill="{{ $i < $avgStars ? '#FFA800' : '#E5E5E5' }}"/>
                                    @endfor
                                </svg>
                            </span>
                            <span class="text">
                                <a href="#nav-review" onclick="document.getElementById('nav-review-tab')?.click()">{{ $reviewCount }} {{ $reviewCount === 1 ? 'Review' : 'Reviews' }}</a>
                            </span>
                        </div>

                        <div class="price">
                            @if($hasDiscount)
                                <span class="price-cut">{{ format_amount($listPrice) }}</span>
                            @endif
                            <span class="new-price">{{ format_amount($finalPrice) }}</span>
                        </div>

                        @if($shortText)
                            <p class="content-paragraph">{{ $shortText }}</p>
                        @endif

                        <hr>

                        <div class="product-availability">
                            <span>Availability : </span>
                            @if($qtyStock > 0)
                                <span class="inner-text">{{ $qtyStock }} Products Available</span>
                            @else
                                <span class="inner-text" style="color:#d72c0d;">Out of stock</span>
                            @endif
                        </div>

                        @if($sizes->count())
                            <div class="product-size">
                                <p class="size-title">Size</p>
                                <div class="size-section">
                                    <span class="size-text">Select your size</span>
                                    <div class="toggle-btn">
                                        <span class="toggle-btn2"></span>
                                        <span class="chevron">
                                            <svg width="11" height="7" viewBox="0 0 11 7" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5.4 6.8L0 1.4L1.4 0L5.4 4L9.4 0L10.8 1.4L5.4 6.8Z" fill="#222222"/></svg>
                                        </span>
                                    </div>
                                </div>
                                <ul class="size-option">
                                    @foreach($sizes as $sizeOpt)
                                        <li class="option">
                                            <span class="option-text">{{ $sizeOpt }}</span>
                                            <span class="option-measure">&nbsp;</span>
                                        </li>
                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="product-quantity">
                            <div class="quantity-wrapper">
                                <div class="quantity" id="pd-qty">
                                    <span class="minus" role="button">-</span>
                                    <span class="number" id="product-qty">1</span>
                                    <span class="plus" role="button">+</span>
                                </div>
                                <div class="wishlist" title="Wishlist">
                                    <span>
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M17 1C14.9 1 13.1 2.1 12 3.7C10.9 2.1 9.1 1 7 1C3.7 1 1 3.7 1 7C1 13 12 22 12 22C12 22 23 13 23 7C23 3.7 20.3 1 17 1Z" stroke="#797979" stroke-width="2" stroke-miterlimit="10" stroke-linecap="square"/>
                                        </svg>
                                    </span>
                                </div>
                            </div>
                            <a href="javascript:void(0)" class="shop-btn" id="pd-add-cart">
                                <span>
                                    <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M8.25357 3.32575C8.25357 4.00929 8.25193 4.69283 8.25467 5.37583C8.25576 5.68424 8.31536 5.74439 8.62431 5.74439C9.964 5.74603 11.3031 5.74275 12.6428 5.74603C13.2728 5.74767 13.7397 6.05663 13.9246 6.58104C14.2209 7.42098 13.614 8.24232 12.6762 8.25052C11.5919 8.25982 10.5075 8.25271 9.4232 8.25271C9.17714 8.25271 8.93107 8.25216 8.68501 8.25271C8.2913 8.2538 8.25412 8.29154 8.25412 8.69838C8.25357 10.0195 8.25686 11.3412 8.25248 12.6624C8.25029 13.2836 7.92603 13.7544 7.39891 13.9305C6.56448 14.2088 5.75848 13.6062 5.74863 12.6821C5.73824 11.7251 5.74645 10.7687 5.7459 9.81173C5.7459 9.41965 5.74754 9.02812 5.74535 8.63604C5.74371 8.30849 5.69012 8.2538 5.36204 8.25326C4.02235 8.25162 2.68321 8.25545 1.34352 8.25107C0.719613 8.24943 0.249902 7.93008 0.0710952 7.40348C-0.212153 6.57065 0.388245 5.75916 1.31017 5.74658C2.14843 5.73564 2.98669 5.74384 3.82495 5.74384C4.30779 5.74384 4.79062 5.74384 5.274 5.74384C5.72184 5.7433 5.7459 5.71869 5.7459 5.25716C5.7459 3.95406 5.74317 2.65096 5.74699 1.34786C5.74863 0.720643 6.0625 0.253102 6.58799 0.0704598C7.40875 -0.213893 8.21803 0.370671 8.25248 1.27349C8.25303 1.29154 8.25303 1.31013 8.25303 1.32817C8.25357 1.99531 8.25357 2.66026 8.25357 3.32575Z" fill="white"/>
                                    </svg>
                                </span>
                                <span>Add to Cart</span>
                            </a>
                        </div>

                        <hr>

                        <div class="product-details">
                            @if(!empty($cate))
                                <p class="category">Category : <span class="inner-text">{{ $cate->name }}</span></p>
                            @endif
                            @if(!empty($item->product_code) || !empty($item->slug))
                                <p class="sku">SKU : <span class="inner-text">{{ $item->product_code ?: strtoupper(substr($item->slug, 0, 12)) }}</span></p>
                            @endif
                        </div>

                        <hr>

                        <div class="product-share">
                            <p>Share This:</p>
                            <div class="social-icons">
                                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($shareUrl) }}" target="_blank" rel="noopener">
                                    <span class="facebook">
                                        <svg width="10" height="16" viewBox="0 0 10 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M3 16V9H0V6H3V4C3 1.3 4.7 0 7.1 0C8.3 0 9.2 0.1 9.5 0.1V2.9H7.8C6.5 2.9 6.2 3.5 6.2 4.4V6H10L9 9H6.3V16H3Z" fill="#3E75B2"/></svg>
                                    </span>
                                </a>
                                <a href="https://pinterest.com/pin/create/button/?url={{ urlencode($shareUrl) }}&description={{ urlencode($item->product_name) }}" target="_blank" rel="noopener">
                                    <span class="pinterest">
                                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M8 0C3.6 0 0 3.6 0 8C0 11.4 2.1 14.3 5.1 15.4C5 14.8 5 13.8 5.1 13.1C5.2 12.5 6 9.1 6 9.1C6 9.1 5.8 8.7 5.8 8C5.8 6.9 6.5 6 7.3 6C8 6 8.3 6.5 8.3 7.1C8.3 7.8 7.9 8.8 7.6 9.8C7.4 10.6 8 11.2 8.8 11.2C10.2 11.2 11.3 9.7 11.3 7.5C11.3 5.6 9.9 4.2 8 4.2C5.7 4.2 4.4 5.9 4.4 7.7C4.4 8.4 4.7 9.1 5 9.5C5 9.7 5 9.8 5 9.9C4.9 10.2 4.8 10.7 4.8 10.8C4.8 10.9 4.7 11 4.5 10.9C3.5 10.4 2.9 9 2.9 7.8C2.9 5.3 4.7 3 8.2 3C11 3 13.1 5 13.1 7.6C13.1 10.4 11.4 12.6 8.9 12.6C8.1 12.6 7.3 12.2 7.1 11.7C7.1 11.7 6.7 13.2 6.6 13.6C6.4 14.3 5.9 15.2 5.6 15.7C6.4 15.9 7.2 16 8 16C12.4 16 16 12.4 16 8C16 3.6 12.4 0 8 0Z" fill="#E12828"/></svg>
                                    </span>
                                </a>
                                <a href="https://twitter.com/intent/tweet?url={{ urlencode($shareUrl) }}&text={{ urlencode($item->product_name) }}" target="_blank" rel="noopener">
                                    <span class="twitter">
                                        <svg width="18" height="14" viewBox="0 0 18 14" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M17.0722 1.60052C16.432 1.88505 15.7562 2.06289 15.0448 2.16959C15.7562 1.74278 16.3253 1.06701 16.5742 0.248969C15.8985 0.640206 15.1515 0.924742 14.3335 1.10258C13.6933 0.426804 12.7686 0 11.7727 0C9.85206 0 8.28711 1.56495 8.28711 3.48557C8.28711 3.7701 8.32268 4.01907 8.39382 4.26804C5.51289 4.12577 2.9165 2.73866 1.17371 0.604639C0.889175 1.13814 0.71134 1.70722 0.71134 2.34742C0.71134 3.5567 1.31598 4.62371 2.27629 5.26392C1.70722 5.22835 1.17371 5.08608 0.675773 4.83711V4.87268C0.675773 6.5799 1.88505 8.00258 3.48557 8.32268C3.20103 8.39382 2.88093 8.42938 2.56082 8.42938C2.34742 8.42938 2.09845 8.39382 1.88505 8.35825C2.34742 9.74536 3.62784 10.7768 5.15722 10.7768C3.94794 11.7015 2.45412 12.2706 0.818041 12.2706C0.533505 12.2706 0.248969 12.2706 0 12.2351C1.56495 13.2309 3.37887 13.8 5.37062 13.8C11.8082 13.8 15.3294 8.46495 15.3294 3.84124C15.3294 3.69897 15.3294 3.52113 15.3294 3.37887C16.0052 2.9165 16.6098 2.31186 17.0722 1.60052Z" fill="#3FD1FF"/></svg>
                                    </span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ── Tabs: Description / Reviews / Additional ── --}}
<section class="product product-description">
    <div class="container">
        <div class="product-detail-section">
            <nav>
                <div class="nav nav-tabs nav-item" id="nav-tab" role="tablist">
                    <button class="nav-link active" id="nav-home-tab" data-bs-toggle="tab" data-bs-target="#nav-home" type="button" role="tab" aria-controls="nav-home" aria-selected="true">Description</button>
                    <button class="nav-link" id="nav-review-tab" data-bs-toggle="tab" data-bs-target="#nav-review" type="button" role="tab" aria-controls="nav-review" aria-selected="false">Reviews</button>
                    <button class="nav-link" id="nav-additional-tab" data-bs-toggle="tab" data-bs-target="#nav-additional" type="button" role="tab" aria-controls="nav-additional" aria-selected="false">Additional Info</button>
                    @if($showProductTags)
                        <button class="nav-link" id="nav-tags-tab" data-bs-toggle="tab" data-bs-target="#nav-tags" type="button" role="tab" aria-controls="nav-tags" aria-selected="false">Tags</button>
                    @endif
                </div>
            </nav>

            <div class="tab-content tab-item" id="nav-tabContent">
                {{-- Description --}}
                <div class="tab-pane fade show active" id="nav-home" role="tabpanel" aria-labelledby="nav-home-tab" tabindex="0" data-aos="fade-up">
                    <div class="product-intro-section">
                        <h5 class="intro-heading">Introduction</h5>
                        <div class="product-details no-style">
                            {!! $item->product_details ?: ($item->short_discriiption ?: '<p>No description available.</p>') !!}
                        </div>
                    </div>
                    @if($specs->count())
                        <div class="product-feature">
                            <h5 class="intro-heading">Features :</h5>
                            <ul>
                                @foreach($specs as $spec)
                                    <li><p>{{ $spec }}</p></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                {{-- Reviews --}}
                <div class="tab-pane fade" id="nav-review" role="tabpanel" aria-labelledby="nav-review-tab" tabindex="0">
                    <div class="product-review-section" data-aos="fade-up">
                        <h5 class="intro-heading">Reviews</h5>

                        @if(session('message'))
                            <div class="t4-review-flash {{ session('msg_type') === 'error' ? 'is-error' : 'is-success' }}" style="margin-bottom:16px;">{{ session('message') }}</div>
                        @endif

                        <div class="review-wrapper">
                            @forelse($approvedReviews as $rev)
                                <div class="wrapper">
                                    <div class="wrapper-aurthor">
                                        <div class="wrapper-info">
                                            <div class="aurthor-img">
                                                <img src="{{ asset('theme4/assets/images/homepage-one/aurthor-img-1.webp') }}" alt="{{ $rev->name }}" onerror="this.style.display='none'">
                                            </div>
                                            <div class="author-details">
                                                <h5>{{ $rev->name }}</h5>
                                                @if($rev->created_at)
                                                    <p>{{ \Carbon\Carbon::parse($rev->created_at)->format('d M Y') }}</p>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="ratings">
                                            <span>
                                                <svg width="75" height="15" viewBox="0 0 75 15" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    @for($i = 0; $i < 5; $i++)
                                                        <path d="M{{ 7.5 + $i * 15 }} 0L{{ 9.18386 + $i * 15 }} 5.18237H{{ 14.6329 + $i * 15 }}L{{ 10.2245 + $i * 15 }} 8.38525L{{ 11.9084 + $i * 15 }} 13.5676L{{ 7.5 + $i * 15 }} 10.3647L{{ 3.09161 + $i * 15 }} 13.5676L{{ 4.77547 + $i * 15 }} 8.38525L{{ 0.367076 + $i * 15 }} 5.18237H{{ 5.81614 + $i * 15 }}L{{ 7.5 + $i * 15 }} 0Z" fill="{{ $i < (int)$rev->rate ? '#FFA800' : '#E5E5E5' }}"/>
                                                    @endfor
                                                </svg>
                                            </span>
                                            <span>({{ number_format((float)$rev->rate, 1) }})</span>
                                        </div>
                                    </div>
                                    <div class="wrapper-description">
                                        <p class="wrapper-details">{{ $rev->review }}</p>
                                    </div>
                                </div>
                            @empty
                                <p class="t4-review-empty">No reviews yet. Be the first to review this product.</p>
                            @endforelse
                        </div>

                        <div class="review-form t4-review-form" style="margin-top:28px;">
                            <h5 class="comment-title">Write a review</h5>
                            <p class="t4-review-note">New reviews appear after admin approval.</p>
                            <form action="{{ url('/rating_submit') }}" method="POST">
                                @csrf
                                <input type="hidden" name="pid" value="{{ $item->id }}">
                                <div class="review-inner-form">
                                    <div class="review-form-name">
                                        <label for="t4-review-name">Your name *</label>
                                        <input class="form-control" id="t4-review-name" type="text" name="name" value="{{ old('name') }}" required maxlength="120" placeholder="Your name">
                                    </div>
                                    <div class="review-form-name">
                                        <label for="t4-review-email">Your email *</label>
                                        <input class="form-control" id="t4-review-email" type="email" name="email" value="{{ old('email') }}" required maxlength="191" placeholder="you@email.com">
                                    </div>
                                </div>
                                <div class="review-form-name mb-3">
                                    <label for="t4-review-rating">Rating *</label>
                                    <select class="form-select form-control" id="t4-review-rating" name="rating" required>
                                        <option value="5" {{ (string) old('rating', '5') === '5' ? 'selected' : '' }}>5 stars — Excellent</option>
                                        <option value="4" {{ (string) old('rating') === '4' ? 'selected' : '' }}>4 stars — Good</option>
                                        <option value="3" {{ (string) old('rating') === '3' ? 'selected' : '' }}>3 stars — Average</option>
                                        <option value="2" {{ (string) old('rating') === '2' ? 'selected' : '' }}>2 stars — Fair</option>
                                        <option value="1" {{ (string) old('rating') === '1' ? 'selected' : '' }}>1 star — Poor</option>
                                    </select>
                                </div>
                                <div class="review-form-name mb-3">
                                    <label for="t4-review-text">Your review *</label>
                                    <textarea class="form-control" id="t4-review-text" name="review" rows="4" required maxlength="2000" placeholder="Share your experience">{{ old('review') }}</textarea>
                                </div>
                                @if($errors->any())
                                    <p class="t4-review-flash is-error">{{ $errors->first() }}</p>
                                @endif
                                <div class="review-btn">
                                    <button class="shop-btn" type="submit">Submit review</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Additional Info --}}
                <div class="tab-pane fade" id="nav-additional" role="tabpanel" aria-labelledby="nav-additional-tab" tabindex="0" data-aos="fade-up">
                    <div class="product-intro-section">
                        <h5 class="intro-heading">Additional Information</h5>
                        <div class="product-details no-style">
                            @if(!empty($item->add_info))
                                {!! $item->add_info !!}
                            @else
                                <ul>
                                    @if(!empty($item->made_in))
                                        <li><p>Made in: {{ $item->made_in }}</p></li>
                                    @endif
                                    @if(!empty($item->ptype))
                                        <li><p>Product type: {{ $item->ptype }}</p></li>
                                    @endif
                                    @if(!empty($item->size))
                                        <li><p>Size: {{ $item->size }}</p></li>
                                    @endif
                                    @if($brandName)
                                        <li><p>Brand: {{ $brandName }}</p></li>
                                    @endif
                                    @if($specs->isEmpty() && empty($item->made_in) && empty($item->ptype) && empty($item->size) && !$brandName)
                                        <p>No additional information available.</p>
                                    @endif
                                    @foreach($specs as $spec)
                                        <li><p>{{ $spec }}</p></li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                </div>

                @if($showProductTags)
                {{-- Tags --}}
                <div class="tab-pane fade" id="nav-tags" role="tabpanel" aria-labelledby="nav-tags-tab" tabindex="0" data-aos="fade-up">
                    <div class="product-intro-section">
                        <h5 class="intro-heading">Tags</h5>
                        <div class="product-details no-style t4-product-tags">
                            <ul class="t4-tag-list" style="list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:8px;">
                                @foreach($productTags as $tag)
                                    <li style="margin:0;">
                                        <a href="{{ url('/tags/' . \Illuminate\Support\Str::slug($tag)) }}"
                                           style="display:inline-block;padding:6px 12px;border:1px solid #e8e8ec;border-radius:999px;background:#f7f7f9;color:#333;text-decoration:none;font-size:13px;">
                                            {{ $tag }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- ── Related products ── --}}
@if($related->count())
<section class="product weekly-sale product-weekly footer-padding">
    <div class="container">
        <div class="section-title">
            <h5>Related Products</h5>
            @if(!empty($cate))
                <a href="{{ url('/category/' . ($cate->slug ?? '')) }}" class="view">View All</a>
            @endif
        </div>
        <div class="weekly-sale-section">
            <div class="row g-5">
                @foreach($related->take(8) as $v)
                    <div class="col-lg-3 col-md-6">
                @include('theme4.product_box')
            </div>
            @endforeach
        </div>
        </div>
    </div>
</section>
@endif
@endsection

@push('scripts')
<script>
(function () {
    var qtyEl = document.getElementById('product-qty');
    var wrap = document.getElementById('pd-qty');
    if (wrap && qtyEl) {
        wrap.querySelector('.plus')?.addEventListener('click', function () {
            var n = parseInt(qtyEl.textContent, 10) || 1;
            qtyEl.textContent = String(n + 1);
        });
        wrap.querySelector('.minus')?.addEventListener('click', function () {
            var n = parseInt(qtyEl.textContent, 10) || 1;
            if (n > 1) qtyEl.textContent = String(n - 1);
        });
    }
    document.getElementById('pd-add-cart')?.addEventListener('click', function () {
        var qty = parseInt(document.getElementById('product-qty')?.textContent || '1', 10) || 1;
        if (typeof addToCart === 'function') {
            addToCart({{ (int) $item->id }}, qty);
        }
    });

    // Open reviews tab if hash
    if (window.location.hash === '#nav-review' || window.location.hash === '#t4-reviews') {
        document.getElementById('nav-review-tab')?.click();
    }

    // Refresh AOS after tab show
    document.querySelectorAll('[data-bs-toggle="tab"]').forEach(function (btn) {
        btn.addEventListener('shown.bs.tab', function () {
            if (window.AOS) AOS.refresh();
        });
    });
})();
</script>
@endpush
