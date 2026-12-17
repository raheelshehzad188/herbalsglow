@extends($layout)
@section('body_class', 'page-home')
@section('content')
@php
    $assets = $assets_url ?? asset('theme5') . '/';
    $isBrands = ($browse ?? '') === 'brands';
    $brandLogo = function ($brand) use ($assets) {
        $slug = strtolower(trim((string) ($brand->slug ?? '')));
        $bundled = $slug !== '' && is_file(public_path('theme5/images/brands/' . $slug . '.webp'))
            ? $assets . 'images/brands/' . $slug . '.webp'
            : '';
        $image = trim((string) ($brand->image ?? ''));
        if ($image !== '') {
            return storefront_img($image, $bundled);
        }
        return $bundled;
    };
@endphp
<section class="section hc-page">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <ol>
                <li><a href="{{ url('/') }}">Home</a></li>
                <li>{{ $title ?? ($isBrands ? 'Brands' : 'Categories') }}</li>
            </ol>
        </nav>
        <div class="section__head">
            <h1 class="section__title">{{ $title ?? ($isBrands ? 'Brands' : 'Categories') }}</h1>
        </div>
        @if($isBrands)
            <ul class="brands" style="margin-top:8px">
                @forelse($items as $brand)
                    @php $logo = $brandLogo($brand); @endphp
                    <li><a class="brand" href="{{ !empty($brand->slug) ? url('/brand/' . $brand->slug) : url('/shop') }}">
                        @if($logo !== '')
                            <img src="{{ $logo }}" alt="{{ $brand->name }}" width="368" height="212" loading="lazy">
                        @else
                            <span class="brand__name">{{ $brand->name }}</span>
                        @endif
                    </a></li>
                @empty
                    <li>No brands yet.</li>
                @endforelse
            </ul>
        @else
            <ul class="categories" style="margin-top:8px">
                @forelse($items as $category)
                    <li><a class="category" href="{{ category_url($category) }}">
                        <img src="{{ storefront_img($category->image ?? '', $assets.'images/categories/hair-color-cream.webp') }}" alt="{{ $category->name }}" width="300" height="300" loading="lazy">
                        <span>{{ $category->name }}</span>
                    </a></li>
                @empty
                    <li>No categories yet.</li>
                @endforelse
            </ul>
        @endif
    </div>
</section>
@endsection
