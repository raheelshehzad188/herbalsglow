@extends($layout)
@section('content')
<section class="section hc-page">
    <div class="container">
        <h1 class="section__title">{{ $title ?? 'Wishlist' }}</h1>
        <div class="product-grid" style="margin-top:24px">
            @forelse(($best ?? []) as $v)
                @include('theme5.product_box')
            @empty
                <p>No wishlist items.</p>
            @endforelse
        </div>
    </div>
</section>
@endsection
