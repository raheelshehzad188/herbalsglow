@extends('admins.master')

@section('title', 'Order #'.($order->order_no ?: $order->id))
@section('order','active')
@section('orderc1','collapse in')
@section('order1','active')

@section('content')
@php
    $dstatus = (int) ($order->dstatus ?? 0);
    $statusMap = [
        0 => 'Unfulfilled',
        1 => 'Completed',
        2 => 'Delivered',
        3 => 'Canceled',
        4 => 'Dispatched',
    ];
    $statusLabel = $statusMap[$dstatus] ?? 'Unfulfilled';
    $subtotal = 0;
    foreach ($lineItems as $li) {
        $subtotal += $li['line'];
    }
    $shipping = (float) ($setting->shipping_charges ?? 0);
@endphp

<div class="wrapper wrapper-content animated fadeInRight sa-order-detail">
    @if(session('msg'))
        <div class="sa-card" style="margin-bottom:14px;">{{ session('msg') }}</div>
    @endif
    <div class="sa-page-head" style="align-items:flex-start;">
        <div>
            <p class="sa-muted" style="margin:0 0 6px;">
                <a href="{{ route('admins.orders') }}">Orders</a> / #{{ $order->order_no ?: $order->id }}
            </p>
            <h2 class="sa-h2" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                #{{ $order->order_no ?: $order->id }}
                <span class="sa-badge {{ $dstatus === 0 ? 'is-draft' : ($dstatus === 3 ? 'is-paused' : 'is-active') }}">{{ $statusLabel }}</span>
            </h2>
            <p class="sa-muted" style="margin:4px 0 0;">
                {{ $order->created_at ? \Carbon\Carbon::parse($order->created_at)->format('F j, Y \\a\\t g:i A') : '' }}
                · {{ $order->payment_method ?: 'Cash on Delivery' }}
            </p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('admins.orders') }}" class="sa-btn sa-btn-secondary">Back to orders</a>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="sa-card">
                <div class="sa-card-head">
                    <h3>Products</h3>
                </div>
                <div class="table-responsive">
                    <table class="sa-table">
                        <thead>
                        <tr>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Price</th>
                            <th>Total</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($lineItems as $item)
                            <tr>
                                <td>
                                    <div style="display:flex;gap:12px;align-items:center;">
                                        @if(!empty($item['image']))
                                            <img src="{{ storefront_img($item['image']) }}" alt="" style="width:48px;height:48px;object-fit:cover;border-radius:8px;border:1px solid #eee;">
                                        @endif
                                        <div>
                                            <strong>{{ $item['name'] }}</strong>
                                            @if(!empty($item['sku']))
                                                <div class="sa-muted" style="font-size:12px;">SKU: {{ $item['sku'] }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $item['qty'] }}</td>
                                <td>Rs {{ number_format($item['unit'], 0) }}</td>
                                <td>Rs {{ number_format($item['line'], 0) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="sa-muted">No line items found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div style="padding-top:12px;border-top:1px solid #eee;margin-top:8px;">
                    <div style="display:flex;justify-content:space-between;margin:6px 0;"><span class="sa-muted">Subtotal</span><strong>Rs {{ number_format($subtotal, 0) }}</strong></div>
                    <div style="display:flex;justify-content:space-between;margin:6px 0;"><span class="sa-muted">Shipping</span><strong>Rs {{ number_format($shipping, 0) }}</strong></div>
                    <div style="display:flex;justify-content:space-between;margin:10px 0 0;font-size:16px;"><span>Total</span><strong>Rs {{ number_format((float) $order->amount + $shipping, 0) }}</strong></div>
                </div>
            </div>

            <div class="sa-card">
                <div class="sa-card-head">
                    <h3>Fulfillment &amp; tracking</h3>
                    <small>Courier, tracking number and customer-facing track URL</small>
                </div>
                <form method="post" action="{{ route('admins.up_delivery_status') }}">
                    @csrf
                    <input type="hidden" name="id" value="{{ $order->id }}">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="sa-field">
                                <label>Fulfillment status</label>
                                <select name="dstatus" class="form-control" required>
                                    <option value="0" {{ $dstatus === 0 ? 'selected' : '' }}>Unfulfilled / Pending</option>
                                    <option value="4" {{ $dstatus === 4 ? 'selected' : '' }}>Dispatched</option>
                                    <option value="1" {{ $dstatus === 1 ? 'selected' : '' }}>Completed</option>
                                    <option value="2" {{ $dstatus === 2 ? 'selected' : '' }}>Delivered</option>
                                    <option value="3" {{ $dstatus === 3 ? 'selected' : '' }}>Canceled</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="sa-field">
                                <label>Shipping company</label>
                                <input type="text" name="company" class="form-control" placeholder="TCS, Leopards, Trax…" value="{{ $order->shipping_company ?? '' }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="sa-field">
                                <label>Tracking number</label>
                                <input type="text" name="track_no" class="form-control" placeholder="CN / AWB number" value="{{ $order->track_no ?? '' }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="sa-field">
                                <label>Tracking URL</label>
                                <input type="url" name="track_url" class="form-control" placeholder="https://…" value="{{ $order->track_url ?? '' }}">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="sa-field">
                                <label>Note (internal / customer)</label>
                                <textarea name="note" class="form-control" rows="3" placeholder="Optional note">{{ $order->note ?? '' }}</textarea>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="sa-btn sa-btn-primary">Update fulfillment</button>
                    @if(!empty($order->track_url))
                        <a href="{{ $order->track_url }}" target="_blank" class="sa-btn sa-btn-secondary">Open tracking link</a>
                    @endif
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="sa-card">
                <div class="sa-card-head"><h3>Customer</h3></div>
                <p style="margin:0 0 8px;"><strong>{{ $order->customer_name }}</strong></p>
                <p class="sa-muted" style="margin:0 0 4px;">{{ $order->email }}</p>
                <p class="sa-muted" style="margin:0;">{{ $order->phone }}</p>
            </div>
            <div class="sa-card">
                <div class="sa-card-head"><h3>Shipping address</h3></div>
                <p style="margin:0;white-space:pre-line;">{{ $order->address }}
{{ $order->city }}{{ $order->city && $order->country ? ', ' : '' }}{{ $order->country }}</p>
            </div>
            <div class="sa-card">
                <div class="sa-card-head"><h3>Payment</h3></div>
                <p style="margin:0;">{{ $order->payment_method ?: 'Cash on Delivery' }}</p>
                <p class="sa-muted" style="margin:8px 0 0;">Paid amount on order: Rs {{ number_format((float) $order->amount, 0) }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
