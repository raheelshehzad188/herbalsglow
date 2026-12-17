@extends($layout)
@section('content')
<section class="section hc-page">
    <div class="container">
        <h1 class="section__title">Blog</h1>
        <div class="product-grid" style="margin-top:24px">
            @forelse($post as $v)
                @php
                    $title = $v->title ?? $v->title_english ?? 'Blog';
                    $img = storefront_img($v->image ?? '', asset('theme5/images/banners/guide-model.webp'));
                @endphp
                <article class="card">
                    <a class="card__image" href="{{ blog_url($v) }}"><img src="{{ $img }}" alt="{{ $title }}"></a>
                    <div class="card__body">
                        <h3 class="card__name"><a href="{{ blog_url($v) }}">{{ $title }}</a></h3>
                    </div>
                </article>
            @empty
                <p>No blog posts yet.</p>
            @endforelse
        </div>
        @if(isset($post) && method_exists($post, 'links'))
            <div style="margin-top:24px">{{ $post->links() }}</div>
        @endif
    </div>
</section>
@endsection
