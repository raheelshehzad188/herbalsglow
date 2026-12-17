@extends($layout ?? 'theme4.layout')

@section('content')
@php
    $items = collect($faq ?? []);
@endphp
<section style="padding:48px 0 64px;">
    <div class="container" style="max-width:860px;">
        <h1 style="font-size:28px;font-weight:700;margin:0 0 10px;">Frequently Asked Questions</h1>
        <p style="color:#6e6d79;margin:0 0 28px;">Quick answers about orders, shipping, and our products.</p>

        @forelse($items as $item)
            <div style="border:1px solid #eee;border-radius:12px;padding:16px 18px;margin-bottom:12px;background:#fff;">
                <h3 style="font-size:16px;font-weight:700;margin:0 0 8px;">{{ $item->question }}</h3>
                <div style="font-size:14px;line-height:1.6;color:#333;">
                    {!! $item->answer !!}
                </div>
            </div>
        @empty
            <p style="color:#6e6d79;">No FAQs published yet.</p>
        @endforelse
    </div>
</section>
@endsection
