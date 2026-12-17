@extends('theme4.layout')

@section('content')
@php
    $list = collect($collections ?? []);
    $t4 = asset('theme4/assets/images/homepage-one');
@endphp
<section class="t4-collections" style="padding:40px 0 60px">
    <div class="container">
        <div class="section-title" style="margin-bottom:28px">
            <div>
                <h1 style="font-size:28px;font-weight:700;margin:0 0 8px">Collections</h1>
                <p style="margin:0;color:#6e6d79;font-size:15px;max-width:640px">
                    All Original &amp; Best Products at Online Webstore. Focus on your fitness goal with our collections.
                </p>
            </div>
        </div>

        @if($list->isEmpty())
            <p style="color:#6e6d79">No collections yet. Import them from Admin → Import data → <strong>Import collections</strong>.</p>
        @else
            <div class="row g-4">
                @foreach($list as $cat)
                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <a href="{{ collection_url($cat) }}" class="t4-collection-card" style="display:block;text-decoration:none;color:inherit;background:#fff;border:1px solid #eee;border-radius:12px;overflow:hidden;height:100%;transition:box-shadow .15s,transform .15s">
                            <div style="aspect-ratio:1/1;background:#f6f6f8;overflow:hidden">
                                <img src="{{ storefront_img($cat->image ?? '', $t4 . '/category-img/dresses.webp') }}"
                                     alt="{{ $cat->name }}"
                                     style="width:100%;height:100%;object-fit:cover;display:block">
                            </div>
                            <div style="padding:14px 16px 18px">
                                <h3 style="font-size:15px;font-weight:700;margin:0 0 6px;line-height:1.35">{{ $cat->name }}</h3>
                                @if(!empty($cat->short_description))
                                    <p style="margin:0;font-size:13px;color:#6e6d79;line-height:1.45;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">
                                        {{ \Illuminate\Support\Str::limit(strip_tags($cat->short_description), 110) }}
                                    </p>
                                @endif
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
<style>
.t4-collection-card:hover { box-shadow: 0 8px 24px rgba(0,0,0,.08); transform: translateY(-2px); }
</style>
@endsection
