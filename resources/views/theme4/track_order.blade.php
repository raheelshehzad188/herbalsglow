@extends($layout)
@section('content')
@php
    $searched = !empty($searched);
    $orders = $orders ?? collect();
    $notFound = $searched && $orders->isEmpty();
    $queryNum = old('num', $searchNum ?? '');
    $queryContact = old('contact', $searchContact ?? '');

    $statusMap = [
        0 => ['label' => 'Pending', 'class' => 'is-pending', 'step' => 1],
        1 => ['label' => 'Processing', 'class' => 'is-processing', 'step' => 2],
        2 => ['label' => 'Delivered', 'class' => 'is-delivered', 'step' => 4],
        3 => ['label' => 'Canceled', 'class' => 'is-canceled', 'step' => 0],
        4 => ['label' => 'Dispatched', 'class' => 'is-dispatched', 'step' => 3],
    ];
@endphp

<style>
.t4-track { padding: 24px 0 80px; }
.t4-track .blog-bradcrum { margin-bottom: 18px; }
.t4-track-hero {
    text-align: center; max-width: 640px; margin: 0 auto 28px;
}
.t4-track-hero h1 { font-size: 32px; font-weight: 700; margin: 0 0 8px; }
.t4-track-hero p { color: #6e6d79; margin: 0; font-size: 15px; line-height: 1.6; }
.t4-track-card {
    background: #fff; border: 1px solid #ececf0; border-radius: 16px;
    box-shadow: 0 8px 30px rgba(24,24,24,.04); padding: 28px;
    max-width: 720px; margin: 0 auto 24px;
}
.t4-track-card h2 { font-size: 20px; font-weight: 700; margin: 0 0 6px; }
.t4-track-card .sub { color: #6e6d79; font-size: 14px; margin-bottom: 20px; }
.t4-track-field { margin-bottom: 14px; }
.t4-track-field label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
.t4-track-field input {
    width: 100%; border: 1px solid #e1e3e5; border-radius: 10px;
    padding: 12px 14px; font-size: 14px; outline: none;
}
.t4-track-field input:focus { border-color: #AE1C9A; box-shadow: 0 0 0 3px rgba(174,28,154,.12); }
.t4-track-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 8px; }
.t4-track-alert {
    max-width: 720px; margin: 0 auto 18px; padding: 12px 14px; border-radius: 10px; font-size: 14px;
}
.t4-track-alert.is-error { background: #fbeae5; color: #8e1f0b; border: 1px solid #f1b7ac; }
.t4-track-alert.is-info { background: #eef6ff; color: #0c3b6e; border: 1px solid #b3d7f5; }
.t4-order-result { max-width: 920px; margin: 0 auto; }
.t4-order-item {
    background: #fff; border: 1px solid #ececf0; border-radius: 16px;
    padding: 22px; margin-bottom: 18px; box-shadow: 0 8px 30px rgba(24,24,24,.04);
}
.t4-order-head {
    display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap;
    padding-bottom: 14px; border-bottom: 1px solid #f0f0f3; margin-bottom: 16px;
}
.t4-order-head strong { font-size: 18px; }
.t4-order-head .meta { color: #6e6d79; font-size: 13px; margin-top: 4px; }
.t4-badge {
    display: inline-flex; align-items: center; padding: 5px 12px; border-radius: 999px;
    font-size: 12px; font-weight: 700;
}
.t4-badge.is-pending { background: #fff5ea; color: #916a00; }
.t4-badge.is-processing { background: #eef6ff; color: #0c3b6e; }
.t4-badge.is-dispatched { background: #f3e8ff; color: #6b21a8; }
.t4-badge.is-delivered { background: #e4f5ef; color: #0c5132; }
.t4-badge.is-canceled { background: #fbeae5; color: #8e1f0b; }
.t4-steps {
    display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 18px 0;
}
.t4-step {
    text-align: center; position: relative; padding-top: 8px;
}
.t4-step .dot {
    width: 14px; height: 14px; border-radius: 50%; margin: 0 auto 8px;
    background: #e1e3e5; border: 2px solid #e1e3e5;
}
.t4-step .label { font-size: 12px; color: #6e6d79; font-weight: 600; }
.t4-step.is-done .dot, .t4-step.is-active .dot { background: #AE1C9A; border-color: #AE1C9A; }
.t4-step.is-done .label, .t4-step.is-active .label { color: #181818; }
.t4-step.is-active .dot { box-shadow: 0 0 0 4px rgba(174,28,154,.18); }
.t4-order-grid {
    display: grid; grid-template-columns: 1.2fr .8fr; gap: 18px;
}
@media (max-width: 768px) {
    .t4-steps, .t4-order-grid { grid-template-columns: 1fr; }
}
.t4-order-products { list-style: none; padding: 0; margin: 0; }
.t4-order-products li {
    display: flex; justify-content: space-between; gap: 12px;
    padding: 10px 0; border-bottom: 1px solid #f3f3f5; font-size: 14px;
}
.t4-order-products li:last-child { border-bottom: none; }
.t4-order-side .row-line { display: flex; justify-content: space-between; gap: 10px; font-size: 14px; margin-bottom: 8px; }
.t4-order-side .row-line span { color: #6e6d79; }
.t4-order-side .total { font-size: 16px; font-weight: 700; margin-top: 10px; padding-top: 10px; border-top: 1px solid #f0f0f3; }
.t4-track-link { display: inline-flex; margin-top: 10px; }
</style>

<section class="t4-track footer-padding">
    <div class="container">
        <div class="blog-bradcrum">
            <span><a href="{{ url('/') }}">Home</a></span>
            <span class="devider">/</span>
            <span><a href="{{ url('/track_order') }}">Track Order</a></span>
        </div>

        <div class="t4-track-hero" data-aos="fade-up">
            <h1>Track Order</h1>
            <p>Enter your order number to see live delivery status, items, and courier details.</p>
        </div>

        @if($notFound)
            <div class="t4-track-alert is-error" data-aos="fade-up">
                No order found for <strong>{{ $queryNum }}</strong>. Check the number and try again.
            </div>
        @endif

        @if(!$searched || $notFound || request()->boolean('again'))
            <div class="t4-track-card" data-aos="fade-up">
                <h2>Find your order</h2>
                <p class="sub">Order number is on your confirmation email / SMS.</p>
                <form method="POST" action="{{ route('trackorder') }}">
                    @csrf
                    <div class="t4-track-field">
                        <label for="track-num">Order number *</label>
                        <input id="track-num" type="text" name="num" required value="{{ $queryNum }}" placeholder="e.g. 62195" autocomplete="off">
                    </div>
                    <div class="t4-track-field">
                        <label for="track-contact">Email or phone (optional)</label>
                        <input id="track-contact" type="text" name="contact" value="{{ $queryContact }}" placeholder="Helps verify your order">
                    </div>
                    <div class="t4-track-actions">
                        <button type="submit" class="shop-btn">Track Order</button>
                    </div>
                </form>
            </div>
        @endif

        @if($orders->isNotEmpty())
            <div class="t4-order-result" data-aos="fade-up">
                <div class="t4-track-alert is-info">
                    Found {{ $orders->count() }} {{ $orders->count() === 1 ? 'order' : 'orders' }}.
                    <a href="{{ url('/track_order?again=1') }}" style="margin-left:8px;font-weight:600;">Track another</a>
                </div>

                @foreach($orders as $order)
                    @php
                        $code = \Illuminate\Support\Facades\Schema::hasColumn('orders', 'dstatus')
                            ? (int) ($order->dstatus ?? 0)
                            : (int) ($order->status ?? 0);
                        // Map plain status when dstatus missing: 0 pending, 1 processing, 2 delivered
                        if (!\Illuminate\Support\Facades\Schema::hasColumn('orders', 'dstatus')) {
                            $code = ((int)($order->status ?? 0) === 2) ? 2 : (((int)($order->status ?? 0) === 1) ? 1 : 0);
                        }
                        $info = $statusMap[$code] ?? $statusMap[0];
                        $step = (int) $info['step'];
                        $items = json_decode($order->product_detail ?? '[]', true);
                        if (!is_array($items)) { $items = []; }
                        // normalize common cart shapes
                        $lines = [];
                        if (isset($items['items']) && is_array($items['items'])) {
                            $items = $items['items'];
                        }
                        foreach ($items as $key => $row) {
                            if (!is_array($row)) continue;
                            $name = $row['product_name'] ?? $row['name'] ?? $row['title'] ?? ('Item ' . $key);
                            $qty = (int) ($row['qty'] ?? $row['quantity'] ?? 1);
                            $price = (float) ($row['price'] ?? $row['selling_price'] ?? $row['amount'] ?? 0);
                            $lines[] = compact('name', 'qty', 'price');
                        }
                    @endphp

                    <article class="t4-order-item">
                        <div class="t4-order-head">
                            <div>
                                <strong>Order #{{ $order->order_no }}</strong>
                                <div class="meta">
                                    Placed {{ $order->created_at ? \Carbon\Carbon::parse($order->created_at)->format('d M Y, h:i A') : '—' }}
                                    @if(!empty($order->customer_name)) · {{ $order->customer_name }} @endif
                                </div>
                            </div>
                            <span class="t4-badge {{ $info['class'] }}">{{ $info['label'] }}</span>
                        </div>

                        @if($step > 0)
                            <div class="t4-steps">
                                @foreach([1 => 'Pending', 2 => 'Processing', 3 => 'Dispatched', 4 => 'Delivered'] as $n => $label)
                                    <div class="t4-step {{ $step > $n ? 'is-done' : ($step === $n ? 'is-active' : '') }}">
                                        <div class="dot"></div>
                                        <div class="label">{{ $label }}</div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="t4-order-grid">
                            <div>
                                <h5 style="margin:0 0 10px;font-size:15px;">Items</h5>
                                @if(count($lines))
                                    <ul class="t4-order-products">
                                        @foreach($lines as $line)
                                            <li>
                                                <span>{{ $line['name'] }} × {{ $line['qty'] }}</span>
                                                <strong>{{ format_amount($line['price'] * max(1, $line['qty'])) }}</strong>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p style="color:#6e6d79;font-size:14px;margin:0;">Item details unavailable.</p>
                                @endif
                            </div>
                            <div class="t4-order-side">
                                <div class="row-line"><span>Payment</span><strong>{{ $order->payment_method ?: '—' }}</strong></div>
                                <div class="row-line"><span>Phone</span><strong>{{ $order->phone ?: '—' }}</strong></div>
                                <div class="row-line"><span>City</span><strong>{{ $order->city ?: '—' }}</strong></div>
                                @if(!empty($order->shipping_company))
                                    <div class="row-line"><span>Courier</span><strong>{{ $order->shipping_company }}</strong></div>
                                @endif
                                @if(!empty($order->track_no))
                                    <div class="row-line"><span>Tracking #</span><strong>{{ $order->track_no }}</strong></div>
                                @endif
                                @if(!empty($order->track_url))
                                    <a class="shop-btn t4-track-link" href="{{ $order->track_url }}" target="_blank" rel="noopener">Open courier tracking</a>
                                @endif
                                <div class="row-line total"><span>Total</span><strong>{{ format_amount($order->amount) }}</strong></div>
                                @if(!empty($order->address))
                                    <p style="margin:12px 0 0;font-size:13px;color:#6e6d79;line-height:1.5;">
                                        <strong style="color:#181818;">Ship to:</strong> {{ $order->address }}
                                    </p>
                                @endif
                                @if(!empty($order->note))
                                    <p style="margin:10px 0 0;font-size:13px;color:#6e6d79;"><strong style="color:#181818;">Note:</strong> {{ $order->note }}</p>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
