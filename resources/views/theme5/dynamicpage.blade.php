@extends($layout)
@section('content')
<section class="section hc-page">
    <div class="container">
        <h1 class="section__title">{{ $title ?? ($pages[0]->title ?? 'Page') }}</h1>
        <div class="pdp__html" style="margin-top:20px">{!! $pages[0]->content ?? '' !!}</div>
    </div>
</section>
@endsection
