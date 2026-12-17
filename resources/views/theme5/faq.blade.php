@extends($layout)
@section('content')
<section class="section hc-page">
    <div class="container" style="max-width:860px">
        <h1 class="section__title">Frequently asked questions</h1>
        @forelse(collect($faq ?? []) as $item)
            <div class="hc-summary" style="margin-top:14px">
                <h3>{{ $item->question }}</h3>
                <div class="pdp__html">{!! $item->answer !!}</div>
            </div>
        @empty
            <p style="margin-top:16px">No FAQs published yet.</p>
        @endforelse
    </div>
</section>
@endsection
