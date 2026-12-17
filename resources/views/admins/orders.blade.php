@extends('admins.master')

@section('title','Orders')
@section('order','active')
@section('orderc1','collapse in')
@section('order1','active')

@section('content')
@php
    $fulfillmentLabel = function ($order) {
        $d = isset($order->dstatus) ? (int) $order->dstatus : (int) ($order->status ?? 0);
        if ($d === 1) return ['Completed', 'is-active'];
        if ($d === 2) return ['Delivered', 'is-active'];
        if ($d === 3) return ['Canceled', 'is-paused'];
        if ($d === 4) return ['Dispatched', 'is-active'];
        return ['Unfulfilled', 'is-draft'];
    };
@endphp
<div class="wrapper wrapper-content animated fadeInRight">
    <div class="sa-page-head">
        <div>
            <h2 class="sa-h2">Orders</h2>
            <p class="sa-muted">Open orders for this store. Click an order to add tracking and update fulfillment.</p>
        </div>
    </div>

    <div class="sa-card" style="padding:0;overflow:hidden;">
        <form method="POST" action="{{ route('admins.delete_order') }}">
            @csrf
            <div style="padding:14px 14px 0;display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                <button type="submit" class="sa-btn sa-btn-danger"><i class="fa fa-times"></i> Delete selected</button>
                <span class="sa-muted">{{ count($orders) }} open order{{ count($orders) === 1 ? '' : 's' }}</span>
            </div>
            <div class="table-responsive" style="margin-top:12px;">
                <table class="sa-table dataTables-example">
                    <thead>
                    <tr>
                        <th style="width:36px"><input type="checkbox" id="select_all"></th>
                        <th>Order</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Fulfillment</th>
                        <th>Total</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($orders as $order)
                        @php [$label, $badge] = $fulfillmentLabel($order); @endphp
                        <tr>
                            <td><input type="checkbox" class="emp_checkbox" value="{{ $order->id }}" name="id[]"></td>
                            <td>
                                <a href="{{ url('admin/order-detail/'.$order->id) }}" style="font-weight:700;color:inherit;">
                                    #{{ $order->order_no ?: $order->id }}
                                </a>
                            </td>
                            <td>{{ $order->created_at ? \Carbon\Carbon::parse($order->created_at)->format('M j, Y g:i A') : '—' }}</td>
                            <td>
                                <strong>{{ $order->customer_name }}</strong>
                                <div class="sa-muted" style="font-size:12px;">{{ $order->phone }}</div>
                            </td>
                            <td><span class="sa-badge {{ $badge }}">{{ $label }}</span></td>
                            <td>Rs {{ number_format((float) $order->amount, 0) }}</td>
                            <td style="white-space:nowrap;">
                                <a href="{{ url('admin/order-detail/'.$order->id) }}" class="sa-btn sa-btn-secondary">View</a>
                                <a data-href="{{ route('admins.order_delete', ['id' => $order->id]) }}" class="sa-btn sa-btn-danger delete_record" href="javascript:void(0)">Delete</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding:28px;text-align:center;" class="sa-muted">No open orders yet.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).on('click', '#select_all', function() {
    $(".emp_checkbox").prop("checked", this.checked);
});
$(document).on('click', '.emp_checkbox', function() {
    $('#select_all').prop('checked', $('.emp_checkbox:checked').length == $('.emp_checkbox').length);
});
</script>
@endpush
