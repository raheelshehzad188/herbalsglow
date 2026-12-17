@extends($layout)
@section('content')
@php
    $searched = !empty($searched);
    $orders = $orders ?? collect();
    $notFound = $searched && $orders->isEmpty();
    $queryNum = old('num', $searchNum ?? '');
    $queryContact = old('contact', $searchContact ?? '');
@endphp
<section class="section hc-page">
    <div class="container" style="max-width:720px">
        <h1 class="section__title">Track order</h1>
        @if($notFound)
            <p style="margin-top:16px">No order found for <strong>{{ $queryNum }}</strong>.</p>
        @endif
        @if(!$searched || $notFound)
            <form class="hc-form" style="margin-top:20px" method="POST" action="{{ route('trackorder') }}">
                @csrf
                <input type="text" name="num" required value="{{ $queryNum }}" placeholder="Order number">
                <input type="text" name="contact" value="{{ $queryContact }}" placeholder="Email or phone (optional)">
                <button class="btn btn--primary" type="submit">Track order</button>
            </form>
        @endif
        @foreach($orders as $order)
            <div class="hc-summary" style="margin-top:18px">
                <h2>Order #{{ $order->order_no }}</h2>
                <div class="hc-line"><span>Total</span><strong>{{ format_amount($order->amount) }}</strong></div>
                @if(!empty($order->track_no))
                    <div class="hc-line"><span>Tracking</span><strong>{{ $order->track_no }}</strong></div>
                @endif
                @if(!empty($order->address))
                    <p>{{ $order->address }}</p>
                @endif
            </div>
        @endforeach
    </div>
</section>
@endsection
