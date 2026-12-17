@extends('admins.master')

@section('title','Products')
@section('page_title','Products')
@section('page_subtitle','Manage catalog for this store only.')

@section('product_active','active')
@section('product_active_c1','collapse in')
@section('product_child_2_active','active')

@section('page_actions')
    <a href="{{ route('admins.product_form') }}" class="sa-btn sa-btn-primary">Add product</a>
@endsection

@section('content')
<div class="sa-card" style="padding:0;overflow:hidden;">
    <div class="table-responsive">
        <table class="sa-table dataTables-example">
            <thead>
            <tr>
                <th>Product</th>
                <th>Category</th>
                <th>Price</th>
                <th>Inventory</th>
                <th>Homepage</th>
                <th>Status</th>
                <th style="width:140px;"></th>
            </tr>
            </thead>
            <tbody>
            @foreach($products as $product)
                @php
                    $catName = $product->category->name ?? '—';
                    $price = $product->discount_price > 0 ? $product->discount_price : $product->selling_price;
                @endphp
                <tr>
                    <td>
                        <div class="sa-product-cell">
                            @php $thumb = img_url($product->image_one ?? ''); @endphp
                            @if($thumb !== '')
                                <img src="{{ $thumb }}" alt="" width="40" height="40">
                            @else
                                <span class="sa-product-cell__placeholder" aria-hidden="true"></span>
                            @endif
                            <div>
                                <strong>{{ $product->product_name }}</strong>
                                <div class="sa-muted">{{ $product->slug }}</div>
                            </div>
                        </div>
                    </td>
                    <td>{{ $catName }}</td>
                    <td>{{ $price ? number_format((float)$price, 2) : '—' }}</td>
                    <td>{{ $product->product_quantity }} in stock</td>
                    <td>
                        <label class="sa-switch" title="Show on homepage (Featured)">
                            <input type="checkbox" name="product_featured" data-id="{{ $product->id }}"
                                {{ (int) ($product->Featured ?? 0) === 1 ? 'checked' : '' }}>
                            <span class="sa-switch-slider"></span>
                        </label>
                    </td>
                    <td>
                        <label class="sa-switch" title="Toggle product status">
                            <input type="checkbox" name="product_status" data-id="{{ $product->id }}"
                                {{ $product->status == 1 ? 'checked' : '' }}>
                            <span class="sa-switch-slider"></span>
                        </label>
                    </td>
                    <td style="white-space:nowrap;">
                        <a href="{{ route('admins.product_form',$product->id) }}" class="sa-btn sa-btn-secondary">Edit</a>
                        <a data-href="{{ route('admins.product_delete',['id'=>$product->id]) }}" class="sa-btn sa-btn-danger delete_record" href="javascript:void(0)">Delete</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
function updateStatus(status, product_id) {
    $.ajax({
        url: "{{ route('admins.update_product_status') }}",
        type: "POST",
        data: { _token: "{{ csrf_token() }}", status: status, product_id: product_id },
    });
}
function updateFeatured(featured, product_id) {
    $.ajax({
        url: "{{ route('admins.update_product_featured') }}",
        type: "POST",
        data: { _token: "{{ csrf_token() }}", featured: featured, product_id: product_id },
    });
}
$(document).on('change', 'input[name=product_status]', function(){
    updateStatus($(this).is(':checked') ? 1 : 0, $(this).data('id'));
});
$(document).on('change', 'input[name=product_featured]', function(){
    updateFeatured($(this).is(':checked') ? 1 : 0, $(this).data('id'));
});
</script>
@endpush
