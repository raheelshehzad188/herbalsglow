@extends($layout)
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
    $isLoggedIn = (bool) session('user');
@endphp
<section class="checkout product footer-padding">
    <div class="container">
        <form action="{{ url('/order_submit') }}" method="post" id="checkoutForm">
            @csrf
            <div class="checkout-section">
                <div class="row gy-5">
                    <div class="col-lg-6">
                        <div class="checkout-wrapper">
                            @if(!$isLoggedIn)
                            <a href="{{ url('/login') }}" class="shop-btn">Log into Your Account</a>
                            @else
                            <a href="{{ url('/account') }}" class="shop-btn">Your Account</a>
                            @endif
                            <div class="account-section billing-section">
                                <h5 class="wrapper-heading">Billing Details</h5>
                                <div class="review-form">
                                    <div class="account-inner-form">
                                        <div class="review-form-name">
                                            <label for="fname" class="form-label">Full Name*</label>
                                            <input type="text" id="fname" name="name" class="form-control" placeholder="Your name" required value="{{ $userData->name ?? '' }}">
                                        </div>
                                        <div class="review-form-name">
                                            <label for="phone" class="form-label">Phone*</label>
                                            <input type="tel" id="phone" name="phone" class="form-control" placeholder="03xx xxxxxxx" required value="{{ $userData->phone ?? '' }}">
                                        </div>
                                    </div>
                                    <div class="account-inner-form">
                                        <div class="review-form-name">
                                            <label for="email" class="form-label">Email*</label>
                                            <input type="email" id="email" name="email" class="form-control" placeholder="user@gmail.com" required value="{{ $userData->email ?? '' }}">
                                        </div>
                                        <div class="review-form-name">
                                            <label for="city" class="form-label">Town / City*</label>
                                            <input type="text" id="city" name="city" class="form-control" placeholder="City" value="{{ $userData->city ?? '' }}">
                                        </div>
                                    </div>
                                    <div class="review-form-name">
                                        <label for="country" class="form-label">Country*</label>
                                        <select id="country" name="country" class="form-select">
                                            <option value="Pakistan" selected>Pakistan</option>
                                            <option value="United Kingdom">United Kingdom</option>
                                            <option value="United States">United States</option>
                                            <option value="Bangladesh">Bangladesh</option>
                                            <option value="UAE">UAE</option>
                                        </select>
                                    </div>
                                    <div class="review-form-name address-form">
                                        <label for="address" class="form-label">Address*</label>
                                        <input type="text" id="address" name="address" class="form-control" placeholder="Enter your Address" required value="{{ $userData->address ?? '' }}">
                                    </div>
                                    <div class="review-form-name shipping">
                                        <h5 class="wrapper-heading">Shipping Address</h5>
                                        <p class="paragraph" style="margin:0;">Same as billing address.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="checkout-wrapper">
                            <a href="{{ url('/cart') }}" class="shop-btn">Back to Cart</a>
                            <div class="account-section billing-section">
                                <h5 class="wrapper-heading">Order Summary</h5>
                                <div class="order-summery">
                                    <div class="subtotal product-total">
                                        <h5 class="wrapper-heading">PRODUCT</h5>
                                        <h5 class="wrapper-heading">TOTAL</h5>
                                    </div>
                                    <hr>
                                    <div class="subtotal product-total">
                                        <ul class="product-list">
                                            @forelse($cartProducts as $product)
                                            @php $line = ($product->discount_price ?: $product->selling_price) * $product->qty; @endphp
                                            <li>
                                                <div class="product-info">
                                                    <h5 class="wrapper-heading">{{ $product->product_name }} × {{ $product->qty }}</h5>
                                                </div>
                                                <div class="price">
                                                    <h5 class="wrapper-heading">{{ format_amount($line) }}</h5>
                                                </div>
                                            </li>
                                            @empty
                                            <li>
                                                <div class="product-info">
                                                    <h5 class="wrapper-heading">No products in cart</h5>
                                                </div>
                                            </li>
                                            @endforelse
                                        </ul>
                                    </div>
                                    <hr>
                                    <div class="subtotal product-total">
                                        <h5 class="wrapper-heading">SUBTOTAL</h5>
                                        <h5 class="wrapper-heading">{{ format_amount($tot) }}</h5>
                                    </div>
                                    <div class="subtotal product-total">
                                        <ul class="product-list">
                                            <li>
                                                <div class="product-info">
                                                    <p class="paragraph">SHIPPING</p>
                                                    <h5 class="wrapper-heading">{{ $shipping > 0 ? 'Standard Shipping' : 'Free Shipping' }}</h5>
                                                </div>
                                                <div class="price">
                                                    <h5 class="wrapper-heading">{{ $shipping > 0 ? format_amount($shipping) : format_amount(0) }}</h5>
                </div>
                        </li>
                    </ul>
                                    </div>
                                    <hr>
                                    <div class="subtotal total">
                                        <h5 class="wrapper-heading">TOTAL</h5>
                                        <h5 class="wrapper-heading price">{{ format_amount($grand) }}</h5>
                                    </div>
                                    <div class="subtotal payment-type">
                    @if(!empty($payment_methods) && count($payment_methods))
                                            @foreach($payment_methods as $i => $pm)
                                            <div class="checkbox-item">
                                                <input type="radio" id="pay_{{ $pm->id }}" name="payment_method_id" value="{{ $pm->id }}" {{ $i === 0 ? 'checked' : '' }} required>
                                                <div class="cash">
                                                    <h5 class="wrapper-heading">{{ $pm->title ?? $pm->name }}</h5>
                                                    @if(!empty($pm->detail))
                                                    <p class="paragraph">{{ $pm->detail }}</p>
                                                    @endif
                                                </div>
                                            </div>
                        @endforeach
                    @else
                                            <div class="checkbox-item">
                                                <input type="radio" id="cash" name="payment" value="cod" checked>
                                                <div class="cash">
                                                    <h5 class="wrapper-heading">Cash on Delivery</h5>
                                                </div>
                                            </div>
                    @endif
                                    </div>
                                    <button type="submit" class="shop-btn" style="border:0;width:100%;">Place Order Now</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection
