@extends($layout)
@section('body_class', 'page-checkout')
@section('content')
@php
    $cartProducts = App\Helpers\Cart::products();
    $tot = 0;
    foreach ($cartProducts as $product) {
        $tot += ($product->discount_price ?: $product->selling_price) * $product->qty;
    }
    $shipping = (float) ($setting->shipping_charges ?? 0);
    $grand = $tot + $shipping;
    $userData = isset($user) && count($user) ? $user[0] : null;
@endphp
<section class="bag bag--checkout">
    <div class="container">
        <header class="bag__head">
            <h1>Checkout</h1>
            <p><a href="{{ url('/cart') }}">Back to cart</a></p>
        </header>

        @if(!count($cartProducts))
            <div class="bag__empty">
                <p>Your cart is empty.</p>
                <a class="btn btn--primary" href="{{ url('/shop') }}">Shop now</a>
            </div>
        @else
        <form class="bag__grid" action="{{ url('/order_submit') }}" method="post">
            @csrf
            <div class="bag__form">
                <h2>Billing Details</h2>
                <label>Full name<input type="text" name="name" required value="{{ $userData->name ?? '' }}" placeholder="Your name"></label>
                <label>Phone<input type="tel" name="phone" required value="{{ $userData->phone ?? '' }}" placeholder="03xx xxxxxxx"></label>
                <label>Email<input type="email" name="email" required value="{{ $userData->email ?? '' }}" placeholder="you@email.com"></label>
                <div class="bag__pair">
                    <label>City<input type="text" name="city" value="{{ $userData->city ?? '' }}" placeholder="City"></label>
                    <label>Country
                        <select name="country">
                            <option value="Pakistan" selected>Pakistan</option>
                            <option value="United Kingdom">United Kingdom</option>
                            <option value="United States">United States</option>
                            <option value="UAE">UAE</option>
                        </select>
                    </label>
                </div>
                <label>Address<input type="text" name="address" required value="{{ $userData->address ?? '' }}" placeholder="House, street, area"></label>
                <fieldset class="bag__pay">
                    <legend>Payment method</legend>
                    @php
                        $methods = (!empty($payment_methods) && count($payment_methods)) ? $payment_methods : collect([(object) ['id' => 'cod', 'title' => 'Cash on Delivery', 'detail' => 'Pay when your order arrives.', 'cod' => true]]);
                    @endphp
                    @foreach($methods as $i => $pm)
                        @php
                            $title = $pm->title ?? $pm->name ?? 'Payment';
                            $hay = strtolower($title . ' ' . ($pm->detail ?? ''));
                            $logo = null;
                            if (str_contains($hay, 'jazz')) $logo = 'jazzcash.svg';
                            elseif (str_contains($hay, 'easypaisa') || str_contains($hay, 'easy paisa')) $logo = 'easypaisa.svg';
                            elseif (str_contains($hay, 'master')) $logo = 'mastercard.svg';
                            elseif (str_contains($hay, 'visa') || str_contains($hay, 'card')) $logo = 'visa.svg';
                        @endphp
                        <label class="pay-opt">
                            <input type="radio" name="{{ !empty($pm->cod) ? 'payment' : 'payment_method_id' }}" value="{{ !empty($pm->cod) ? 'cod' : $pm->id }}" {{ $i === 0 ? 'checked' : '' }} required>
                            @if($logo)
                                <img class="pay-opt__logo" src="{{ asset('theme5/images/icons/'.$logo) }}" alt="" width="52" height="28">
                            @else
                                <span class="pay-opt__badge" aria-hidden="true">COD</span>
                            @endif
                            <span class="pay-opt__copy">
                                <strong>{{ $title }}</strong>
                                @if(!empty($pm->detail))<small>{{ $pm->detail }}</small>@endif
                            </span>
                        </label>
                    @endforeach
                </fieldset>
            </div>
            <aside class="bag__summary">
                <h2>Order Summary</h2>
                @foreach($cartProducts as $product)
                    @php $line = ($product->discount_price ?: $product->selling_price) * $product->qty; @endphp
                    <div class="line line--compact">
                        <a href="{{ product_url($product) }}">
                            <img src="{{ storefront_img($product->image_one ?? '', asset('theme5/images/products/apple-hair-color-cream-1000ml.webp')) }}" alt="" width="72" height="72">
                        </a>
                        <div class="line__body">
                            <a class="line__name" href="{{ product_url($product) }}">{{ $product->product_name }}</a>
                            <small>Qty {{ $product->qty }}</small>
                            <strong>Rs. {{ number_format($line) }}</strong>
                        </div>
                    </div>
                @endforeach
                <p class="bag__row"><span>Subtotal</span><strong>Rs. {{ number_format($tot) }}</strong></p>
                <p class="bag__row"><span>Delivery</span><strong>{{ $shipping > 0 ? 'Rs. '.number_format($shipping) : 'Free' }}</strong></p>
                <p class="bag__row bag__row--total"><span>Total</span><strong>Rs. {{ number_format($grand) }}</strong></p>
                <p class="bag__note">Pay when your order arrives. 7 days easy returns on original products.</p>
                <button class="btn btn--buy" type="submit">Place Order Now</button>
            </aside>
        </form>
        @endif
    </div>
</section>
@endsection
