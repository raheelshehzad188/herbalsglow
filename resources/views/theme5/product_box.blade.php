@php
    $sale = intval($v->selling_price ?? 0);
    $deal = intval($v->discount_price ?? 0);
    $price = $deal > 0 ? $deal : $sale;
    $off = ($sale > $deal && $deal > 0) ? (int) round((($sale - $deal) / $sale) * 100) : 0;
    $kind = 'all';
    $catName = strtolower((string) (optional($v->category)->name ?? ''));
    if (strpos($catName, 'gel') !== false) $kind = 'gel';
    elseif (strpos($catName, 'shampoo') !== false) $kind = 'shampoo';
    elseif (strpos($catName, 'cream') !== false) $kind = 'cream';
@endphp
<article class="card card--{{ $cardLayout ?? 'grid' }}" data-kind="{{ $kind }}">
    @if($off > 0)
        <span class="card__badge">-{{ $off }}%</span>
    @endif
    <a class="card__wish" href="{{ url('/wishlist/'.$v->id) }}" aria-label="Add {{ $v->product_name }} to wishlist">
        <svg class="icon" aria-hidden="true"><use href="#i-heart"></use></svg>
    </a>
    <a class="card__image" href="{{ product_url($v) }}">
        <img src="{{ storefront_img($v->image_one ?? '', asset('theme5/images/products/apple-hair-color-cream-1000ml.webp')) }}" alt="{{ $v->product_name }}" width="400" height="400" loading="lazy">
    </a>
    <div class="card__body">
        <h3 class="card__name"><a href="{{ product_url($v) }}">{{ $v->product_name }}</a></h3>
        <div class="card__rating">
            <span class="stars" style="--rating:5" role="img" aria-label="Rated 5 out of 5"></span>
        </div>
        <p class="card__price">
            <strong>Rs. {{ number_format($price) }}</strong>
            @if($off > 0)<del>Rs. {{ number_format($sale) }}</del>@endif
        </p>
        <button class="btn btn--primary card__add" type="button" onclick="addToCart({{ $v->id }})">
            <svg class="icon" aria-hidden="true"><use href="#i-shopping-cart"></use></svg>Add to Cart
        </button>
    </div>
</article>
