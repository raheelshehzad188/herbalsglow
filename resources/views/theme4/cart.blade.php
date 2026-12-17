@extends($layout)
@section('content')
@php
    $emptyImg = asset('theme4/assets/images/homepage-one/empty-cart.webp');
@endphp
<section class="product-cart product footer-padding">
    <div class="container">
        @if(!empty($cartProducts) && count($cartProducts))
        @php $tot = 0; @endphp
        <div class="cart-section">
            <table>
                <tbody>
                    <tr class="table-row table-top-row">
                        <td class="table-wrapper wrapper-product"><h5 class="table-heading">PRODUCT</h5></td>
                        <td class="table-wrapper"><div class="table-wrapper-center"><h5 class="table-heading">PRICE</h5></div></td>
                        <td class="table-wrapper"><div class="table-wrapper-center"><h5 class="table-heading">QUANTITY</h5></div></td>
                        <td class="table-wrapper wrapper-total"><div class="table-wrapper-center"><h5 class="table-heading">TOTAL</h5></div></td>
                        <td class="table-wrapper"><div class="table-wrapper-center"><h5 class="table-heading">ACTION</h5></div></td>
                    </tr>
                    @foreach($cartProducts as $product)
                        @php
                            $unit = $product->discount_price ?: $product->selling_price;
                            $line = $unit * $product->qty;
                            $tot += $line;
                        @endphp
                        <tr class="table-row ticket-row" data-id="{{ $product->id }}">
                            <td class="table-wrapper wrapper-product">
                                <div class="wrapper">
                                    <div class="wrapper-img">
                                        <a href="{{ product_url($product) }}">
                                            <img src="{{ storefront_img($product->image_one ?? '', asset('theme4/assets/images/homepage-one/product-img/product-img-1.webp')) }}" alt="{{ $product->product_name }}">
                                        </a>
                                    </div>
                                    <div class="wrapper-content">
                                        <h5 class="heading">
                                            <a href="{{ product_url($product) }}">{{ $product->product_name }}</a>
                                        </h5>
                                    </div>
                                </div>
                            </td>
                            <td class="table-wrapper">
                                <div class="table-wrapper-center">
                                    <h5 class="heading">{{ format_amount($unit) }}</h5>
                                </div>
                            </td>
                            <td class="table-wrapper">
                                <div class="table-wrapper-center">
                                    <div class="quantity" data-id="{{ $product->id }}">
                                        <span class="minus cart-qty-btn" data-action="dec">-</span>
                                        <span class="number">{{ $product->qty }}</span>
                                        <span class="plus cart-qty-btn" data-action="inc">+</span>
                                    </div>
                                </div>
                            </td>
                            <td class="table-wrapper wrapper-total">
                                <div class="table-wrapper-center">
                                    <h5 class="heading cart-line-total">{{ format_amount($line) }}</h5>
                                </div>
                            </td>
                            <td class="table-wrapper">
                                <div class="table-wrapper-center">
                                    <a href="{{ url('cart/remove/' . $product->id) }}" aria-label="Remove">
                                        <svg width="10" height="10" viewBox="0 0 10 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M9.7 0.3C9.3 -0.1 8.7 -0.1 8.3 0.3L5 3.6L1.7 0.3C1.3 -0.1 0.7 -0.1 0.3 0.3C-0.1 0.7 -0.1 1.3 0.3 1.7L3.6 5L0.3 8.3C-0.1 8.7 -0.1 9.3 0.3 9.7C0.7 10.1 1.3 10.1 1.7 9.7L5 6.4L8.3 9.7C8.7 10.1 9.3 10.1 9.7 9.7C10.1 9.3 10.1 8.7 9.7 8.3L6.4 5L9.7 1.7C10.1 1.3 10.1 0.7 9.7 0.3Z" fill="#AAAAAA"></path>
                                        </svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="wishlist-btn cart-btn">
            <form method="post" action="{{ url('/cart/clear') }}" style="display:inline;">
                @csrf
                <button type="submit" class="clean-btn" style="border:0;cursor:pointer;">Clear Cart</button>
            </form>
            <a href="{{ url('/shop') }}" class="shop-btn update-btn">Continue Shopping</a>
            <a href="{{ url('/checkout') }}" class="shop-btn">Proceed to Checkout</a>
        </div>
        <div class="cart-page-total" style="margin-top:2rem;text-align:right;">
            <h4>Cart total: {{ format_amount($tot) }}</h4>
        </div>
        @else
        <div class="empty-cart text-center" style="padding:4rem 0;">
            <img src="{{ $emptyImg }}" alt="Empty cart" style="max-width:220px;margin-bottom:1.5rem;">
            <h3>Your cart is empty</h3>
            <p class="sa-muted" style="margin:1rem 0 2rem;">Looks like you have not added anything to your cart yet.</p>
            <a href="{{ url('/shop') }}" class="shop-btn">Continue shopping</a>
        </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
(function(){
  var csrf = document.querySelector('meta[name="csrf-token"]');
  if (!csrf) return;
  document.querySelectorAll('.cart-qty-btn').forEach(function(btn){
    btn.addEventListener('click', function(){
      var wrap = btn.closest('.quantity');
      var id = wrap && wrap.getAttribute('data-id');
      if (!id) return;
      var url = btn.getAttribute('data-action') === 'inc'
        ? '{{ url('cart/increment') }}'
        : '{{ url('cart/decrement') }}';
      fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrf.getAttribute('content'),
          'Accept': 'application/json'
        },
        body: JSON.stringify({ id: id })
      }).then(function(){ window.location.reload(); });
    });
  });
})();
</script>
@endpush
