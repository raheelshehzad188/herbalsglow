@extends($layout)
@section('body_class', 'page-cart')
@section('content')
@php
    $tot = 0;
    $count = 0;
    foreach (($cartProducts ?? []) as $product) {
        $unit = $product->discount_price ?: $product->selling_price;
        $tot += $unit * $product->qty;
        $count += $product->qty;
    }
@endphp
<section class="bag">
    <div class="container">
        <header class="bag__head">
            <h1>Your Cart</h1>
            <p>Free delivery all over Pakistan. Pay cash on delivery.</p>
        </header>

        @if(!empty($cartProducts) && count($cartProducts))
        <div class="bag__grid">
            <div class="bag__lines">
                @foreach($cartProducts as $product)
                    @php
                        $unit = $product->discount_price ?: $product->selling_price;
                        $line = $unit * $product->qty;
                    @endphp
                    <div class="line">
                        <a href="{{ product_url($product) }}">
                            <img src="{{ storefront_img($product->image_one ?? '', asset('theme5/images/products/apple-hair-color-cream-1000ml.webp')) }}" alt="" width="72" height="72">
                        </a>
                        <div class="line__body">
                            <a class="line__name" href="{{ product_url($product) }}">{{ $product->product_name }}</a>
                            <strong>Rs. {{ number_format($unit) }}</strong>
                            <div class="line__row">
                                <div class="qty qty--small" role="group" aria-label="Quantity for {{ $product->product_name }}">
                                    <button type="button" data-qty="dec" data-id="{{ $product->id }}" aria-label="Decrease quantity"><svg class="icon" aria-hidden="true"><use href="#i-minus"></use></svg></button>
                                    <span>{{ $product->qty }}</span>
                                    <button type="button" data-qty="inc" data-id="{{ $product->id }}" aria-label="Increase quantity"><svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg></button>
                                </div>
                                <a class="line__remove" href="{{ url('cart/remove/'.$product->id) }}" aria-label="Remove {{ $product->product_name }}"><svg class="icon" aria-hidden="true"><use href="#i-trash-2"></use></svg></a>
                            </div>
                        </div>
                        <p class="line__total">Rs. {{ number_format($line) }}</p>
                    </div>
                @endforeach
            </div>
            <aside class="bag__summary">
                <h2>Order Summary</h2>
                <p class="bag__row"><span>Items</span><strong>{{ $count }}</strong></p>
                <p class="bag__row"><span>Subtotal</span><strong>Rs. {{ number_format($tot) }}</strong></p>
                <p class="bag__row"><span>Delivery</span><strong>Free</strong></p>
                <p class="bag__row bag__row--total"><span>Total</span><strong>Rs. {{ number_format($tot) }}</strong></p>
                <a class="btn btn--buy" href="{{ url('/checkout') }}">Place Order (Cash on Delivery)</a>
                <a class="bag__continue" href="{{ url('/shop') }}">Continue shopping</a>
            </aside>
        </div>
        @else
        <div class="bag__empty">
            <p>Your cart is empty.</p>
            <a class="btn btn--primary" href="{{ url('/shop') }}">Shop now</a>
        </div>
        @endif
    </div>
</section>
<script>
document.querySelectorAll('[data-qty]').forEach(function (button) {
  button.addEventListener('click', function () {
    var token = document.querySelector('meta[name="csrf-token"]');
    var path = button.getAttribute('data-qty') === 'inc' ? '/cart/increment' : '/cart/decrement';
    fetch(path, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': token ? token.getAttribute('content') : ''
      },
      body: JSON.stringify({ id: button.getAttribute('data-id') })
    }).then(function () { window.location.reload(); });
  });
});
</script>
@endsection
