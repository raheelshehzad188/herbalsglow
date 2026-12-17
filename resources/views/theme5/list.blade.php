@extends($layout)
@section('body_class', 'page-home')
@section('content')
@php
    $crumbCategory = (!empty($category_id) && is_object($category_id) && !empty($category_id->name)) ? $category_id : null;
    $pageTitle = $crumbCategory->name ?? ($title ?? 'Shop');
@endphp
<section class="section hc-page">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <ol>
                <li><a href="{{ url('/') }}">Home</a></li>
                @if(!empty($pcategory) && !empty($pcategory->name))
                    <li><a href="{{ category_url($pcategory) }}">{{ $pcategory->name }}</a></li>
                @endif
                <li>{{ $pageTitle }}</li>
            </ol>
        </nav>
        <div class="section__head">
            <h1 class="section__title">{{ $pageTitle }}</h1>
        </div>
        @if($crumbCategory && trim(strip_tags((string) ($crumbCategory->short_description ?? ''))) !== '')
            <div class="section__sub desc-html" style="margin:-8px 0 22px;max-width:760px">{!! pdp_safe_html($crumbCategory->short_description) !!}</div>
        @endif
        @if(($page ?? '') === 'search' && !empty($search_query))
            <p class="filter-note">{{ method_exists($products, 'total') ? $products->total() : $products->count() }} results</p>
        @endif
        <div class="product-grid" id="products-container">
            @forelse($products as $v)
                @include('theme5.product_box')
            @empty
                <p class="product-grid__empty">No products found.</p>
            @endforelse
        </div>
        @if(isset($products) && method_exists($products, 'links'))
            <div style="margin-top:28px">{{ $products->links() }}</div>
        @endif
    </div>
</section>
@endsection
