@extends($layout)
@section('content')
@php $list = collect($collections ?? []); $assets = $assets_url ?? asset('theme5').'/'; @endphp
<section class="section hc-page">
    <div class="container">
        <h1 class="section__title">Collections</h1>
        <ul class="categories" style="margin-top:24px">
            @forelse($list as $cat)
                <li><a class="category" href="{{ collection_url($cat) }}">
                    <img src="{{ storefront_img($cat->image ?? '', $assets.'images/categories/hair-color-cream.webp') }}" alt="{{ $cat->name }}">
                    <span>{{ $cat->name }}</span>
                </a></li>
            @empty
                <li>No collections yet.</li>
            @endforelse
        </ul>
    </div>
</section>
@endsection
