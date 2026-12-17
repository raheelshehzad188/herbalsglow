@extends('admins.master')

@section('title','Completed orders')
@section('order','active')
@section('orderc1','collapse in')
@section('corder','active')

@section('content')
@php
    $fulfillmentLabel = function ($order) {
        $d = isset($order->dstatus) ? (int) $order->dstatus : 2;
        if ($d === 1) return ['Completed', 'is-active'];
        if ($d === 2) return ['Delivered', 'is-active'];
        if ($d === 3) return ['Canceled', 'is-paused'];
        if ($d === 4) return ['Dispatched', 'is-active'];
        return ['Completed', 'is-active'];
    };
@endphp
<div class="wrapper wrapper-content animated fadeInRight">
    <div class="sa-page-head">
        <div>
            <h2 class="sa-h2">Completed orders</h2>
            <p class="sa-muted">Fulfilled, delivered, dispatched or canceled orders.</p>
        </div>
    </div>

    <div class="sa-card" style="padding:0;overflow:hidden;">
        <div class="table-responsive">
            <table class="sa-table dataTables-example">
                <thead>
                <tr>
                    <th>Order</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Status</th>
                    <th>Tracking</th>
                    <th>Total</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse($orders as $order)
                    @php [$label, $badge] = $fulfillmentLabel($order); @endphp
                    <tr>
                        <td><a href="{{ url('admin/order-detail/'.$order->id) }}" style="font-weight:700;color:inherit;">#{{ $order->order_no ?: $order->id }}</a></td>
                        <td>{{ $order->created_at ? \Carbon\Carbon::parse($order->created_at)->format('M j, Y') : '—' }}</td>
                        <td>
                            <strong>{{ $order->customer_name }}</strong>
                            <div class="sa-muted" style="font-size:12px;">{{ $order->phone }}</div>
                        </td>
                        <td><span class="sa-badge {{ $badge }}">{{ $label }}</span></td>
                        <td>
                            @if(!empty($order->track_no))
                                <div>{{ $order->shipping_company ?: 'Courier' }}</div>
                                <div class="sa-muted" style="font-size:12px;">{{ $order->track_no }}</div>
                            @else
                                <span class="sa-muted">—</span>
                            @endif
                        </td>
                        <td>Rs {{ number_format((float) $order->amount, 0) }}</td>
                        <td><a href="{{ url('admin/order-detail/'.$order->id) }}" class="sa-btn sa-btn-secondary">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="padding:28px;text-align:center;" class="sa-muted">No completed orders yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
