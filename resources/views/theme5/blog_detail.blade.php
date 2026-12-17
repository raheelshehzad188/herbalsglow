@extends($layout)
@section('content')
@php
    $v = $blogs_detail;
    $title = $v->title ?? $v->title_english ?? 'Blog';
    $body = $v->content ?? $v->description_english ?? '';
    $img = storefront_img($v->image ?? '', asset('theme5/images/banners/guide-model.webp'));
@endphp
<section class="section hc-page">
    <div class="container" style="max-width:860px">
        <p><a href="{{ url('/blog') }}">Blog</a></p>
        <h1 class="section__title">{{ $title }}</h1>
        <img src="{{ $img }}" alt="{{ $title }}" style="width:100%;border-radius:16px;margin:20px 0">
        <div class="pdp__html">{!! $body !!}</div>
    </div>
</section>
@endsection
