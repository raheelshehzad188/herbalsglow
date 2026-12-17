@extends($layout)
@section('content')
@php $pro = $setting ?? null; @endphp
<section class="section hc-page">
    <div class="container">
        <h1 class="section__title">About us</h1>
        <div class="pdp__html" style="margin-top:20px">
            @if(!empty($pro->about_us))
                {!! $pro->about_us !!}
            @else
                <p>Premium hair color products, delivered across Pakistan. {{ $pro->site_title ?? 'Hair Colors' }}.</p>
            @endif
        </div>
    </div>
</section>
@endsection
