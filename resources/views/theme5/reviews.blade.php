@extends($layout)
@section('body_class', 'page-reviews')
@section('content')
@php
    $assets = $assets_url ?? asset('theme5') . '/';
    $list = collect($reviews ?? []);
    $count = (int) ($reviewCount ?? $list->count());
    $avg = (float) ($avgStars ?? 0);
@endphp

<section class="reviews-hero">
    <div class="container">
        <p class="reviews-hero__eyebrow">Customer love</p>
        <h1 class="reviews-hero__title">What Our Customers Say</h1>
        <p class="reviews-hero__lead">Real feedback from people who colour with us — honest results, everyday confidence.</p>
        @if($count > 0)
            <div class="reviews-hero__stats">
                <span class="stars" style="--rating:{{ round($avg) }}" role="img" aria-label="Rated {{ $avg }} out of 5"></span>
                <strong>{{ number_format($avg, 1) }}</strong>
                <span>based on {{ $count }} review{{ $count === 1 ? '' : 's' }}</span>
            </div>
        @endif
    </div>
</section>

<section class="section section--reviews-page">
    <div class="container">
        @if($list->isNotEmpty())
            <div class="reviews reviews--page">
                @foreach($list as $row)
                    @php
                        $name = trim((string) ($row->name ?? '')) ?: 'Customer';
                        $city = trim((string) ($row->city ?? ''));
                        $text = trim((string) ($row->text ?? ''));
                        $stars = max(1, min(5, (int) ($row->stars ?: 5)));
                        $image = !empty($row->image) ? storefront_img($row->image) : '';
                    @endphp
                    <article class="review review--page">
                        @if($image !== '')
                            <img src="{{ $image }}" alt="" width="160" height="160" loading="lazy">
                        @else
                            <span class="review__avatar" aria-hidden="true">{{ strtoupper(mb_substr($name, 0, 1)) }}</span>
                        @endif
                        <div>
                            <h2>{{ $name }}</h2>
                            @if($city !== '')
                                <p class="review__city">{{ $city }}</p>
                            @endif
                            <span class="stars" style="--rating:{{ $stars }}" role="img" aria-label="Rated {{ $stars }} out of 5"></span>
                            @if($text !== '')
                                <p class="review__text">“{{ $text }}”</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="reviews-empty">
                <h2>No reviews yet</h2>
                <p>Be the first to share your colour story with us.</p>
                <a class="btn btn--primary" href="{{ url('/shop') }}">Shop now</a>
            </div>
        @endif

        <div class="reviews-page__cta">
            <a class="btn btn--ghost" href="{{ url('/') }}">Back to home</a>
            <a class="btn btn--primary" href="{{ url('/shop') }}">Shop hair colour</a>
        </div>
    </div>
</section>
@endsection
