@extends($layout)
@section('content')
<section class="section hc-page">
    <div class="container" style="max-width:720px">
        <h1 class="section__title">Thank you</h1>
        <p style="margin:16px 0">Your order has been received.</p>
        @if(isset($order) && $order)
            @php $orderData = $order->first(); @endphp
            @if($orderData)
                <p>Order number: <strong>{{ $orderData->order_no }}</strong></p>
                <p>Total: {{ format_amount($orderData->amount + ($setting->shipping_charges ?? 0)) }}</p>
            @endif
        @endif
        <a class="btn btn--primary" href="{{ url('/') }}">Back to home</a>
    </div>
</section>
@endsection
