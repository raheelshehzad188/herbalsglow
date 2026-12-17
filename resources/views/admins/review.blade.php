@extends('admins.master')
@section('title','Reviews')
@section('page_title','Reviews')
@section('page_subtitle','Approve reviews, then tick Homepage to show them under What Our Customers Say')
@section('review','is-active')

@section('content')
@php
    use App\Models\Admins\Product;
    $productNames = Product::withoutStore()->whereIn('id', $reviews->pluck('pid')->filter())->pluck('product_name', 'id');
@endphp
<div class="sa-card">
    @if(session('msg'))
        <div class="alert alert-{{ session('msg_type') === 'success' ? 'success' : 'danger' }}" style="margin-bottom:12px;">{{ session('msg') }}</div>
    @endif
    <p class="sa-muted">Pending: <strong>{{ $pendingreviews->count() }}</strong> · Total: <strong>{{ $reviews->count() }}</strong>. Approved reviews show on the product page. Tick Homepage and save to add a review to the homepage section. The three sample quotes are edited under Settings → Theme → Customer reviews.</p>
    <table class="sa-table">
        <thead>
            <tr>
                <th>Product</th>
                <th>Customer</th>
                <th>Review</th>
                <th>Stars</th>
                <th>Homepage</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse($reviews as $review)
            <tr>
                <td>{{ $productNames[$review->pid] ?? ('#' . $review->pid) }}</td>
                <td>
                    {{ $review->name }}
                    <div class="sa-muted">{{ $review->email }}</div>
                </td>
                <td style="max-width:320px;white-space:normal;">{{ $review->review }}</td>
                <td>{{ (int) $review->rate }}/5</td>
                <td style="min-width:220px;">
                    <form method="post" action="{{ route('admins.review') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="review_id" value="{{ $review->id }}">
                        <input type="text" name="city" value="{{ $review->city ?? '' }}" placeholder="City" class="form-control" style="margin-bottom:6px;">
                        @if(!empty($review->image))
                            <img src="{{ storefront_img($review->image) }}" alt="" style="width:36px;height:36px;object-fit:cover;border-radius:50%;display:block;margin-bottom:6px;">
                        @endif
                        <input type="file" name="image" accept="image/*" class="form-control" style="margin-bottom:6px;">
                        <label class="sa-check" style="margin:0 0 6px;">
                            <input type="checkbox" name="show_on_home" value="1" {{ (int) ($review->show_on_home ?? 0) === 1 ? 'checked' : '' }}>
                            <span>Show on homepage</span>
                        </label>
                        <button class="sa-btn sa-btn-secondary" type="submit">Save</button>
                    </form>
                </td>
                <td>
                    <label class="sa-check" style="margin:0;">
                        <input type="checkbox" class="js-review-status" data-id="{{ $review->id }}" {{ (int) $review->status === 1 ? 'checked' : '' }}>
                        <span>{{ (int) $review->status === 1 ? 'Approved' : 'Pending' }}</span>
                    </label>
                </td>
                <td>
                    <a class="sa-btn sa-btn-danger delete_records" href="javascript:void(0)" data-href="{{ route('admins.review_delete', ['id' => $review->id]) }}">Delete</a>
                </td>
            </tr>
            @empty
            <tr><td colspan="7">No reviews yet. The homepage still shows the three quotes from Theme settings until you feature a review here.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

@push('scripts')
<script>
$('.delete_records').on('click', function () {
    var href = $(this).data('href');
    swal({ title: 'Delete this review?', icon: 'warning', buttons: true, dangerMode: true })
        .then(function (ok) { if (ok) window.location.href = href; });
});
$('.js-review-status').on('change', function () {
    var $el = $(this);
    var status = $el.prop('checked') ? 1 : 0;
    $el.closest('label').find('span').text(status ? 'Approved' : 'Pending');
    $.ajax({
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        url: '{{ route('admins.update_review_status') }}',
        type: 'POST',
        data: { review_id: $el.data('id'), Status: status },
        success: function (response) {
            if (typeof showToastr === 'function') showToastr(response.msg, response.msg_type);
        }
    });
});
</script>
@endpush
