@extends($layout)

@section('content')
@php
    $list = collect($collections ?? []);
@endphp
<div class="container-fluid">
    <div class="row px-xl-5">
        <div class="col-12">
            <nav class="breadcrumb bg-light mb-30">
                <a class="breadcrumb-item text-dark" href="{{ url('/') }}">Home</a>
                <span class="breadcrumb-item active">Collections</span>
            </nav>
        </div>
    </div>
</div>
<div class="container-fluid" style="padding-bottom:48px">
    <div class="row px-xl-5">
        <div class="col-12 pb-3">
            <h1 style="font-size:28px;font-weight:700;margin:0 0 8px">Collections</h1>
            <p style="margin:0;color:#6e6d79;font-size:15px;max-width:640px">
                All Original &amp; Best Products at Online Webstore.
            </p>
        </div>
        @if($list->isEmpty())
            <div class="col-12">
                <p style="color:#6e6d79">No collections yet.</p>
            </div>
        @else
            @foreach($list as $cat)
                <div class="col-xl-3 col-lg-4 col-md-6 col-6 pb-4">
                    <a href="{{ collection_url($cat) }}" style="display:block;text-decoration:none;color:inherit;background:#fff;border:1px solid #eee;border-radius:8px;overflow:hidden;height:100%">
                        <div style="aspect-ratio:1/1;background:#f6f6f8;overflow:hidden">
                            <img src="{{ storefront_img($cat->image ?? '') }}"
                                 alt="{{ $cat->name }}"
                                 style="width:100%;height:100%;object-fit:cover;display:block"
                                 onerror="this.style.display='none'">
                        </div>
                        <div style="padding:12px 14px 16px">
                            <h3 style="font-size:15px;font-weight:700;margin:0;line-height:1.35">{{ $cat->name }}</h3>
                        </div>
                    </a>
                </div>
            @endforeach
        @endif
    </div>
</div>
@endsection
