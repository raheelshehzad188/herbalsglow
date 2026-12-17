@extends($layout ?? 'theme4.layout')
@section('content')
<section class="container" style="padding:48px 16px;max-width:960px;margin:0 auto">
    <h1 style="margin:0 0 8px;font-size:28px">What Our Customers Say</h1>
    <p style="margin:0 0 28px;color:#666">All customer reviews</p>
    <div style="display:grid;gap:16px">
        @forelse(collect($reviews ?? []) as $row)
            <article style="padding:18px;border:1px solid #eee;border-radius:8px;background:#fff">
                <h2 style="margin:0 0 4px;font-size:16px">{{ $row->name ?: 'Customer' }}</h2>
                @if(!empty($row->city))
                    <p style="margin:0 0 8px;color:#888;font-size:13px">{{ $row->city }}</p>
                @endif
                <p style="margin:0;line-height:1.5">{{ $row->text }}</p>
            </article>
        @empty
            <p>No reviews published yet.</p>
        @endforelse
    </div>
</section>
@endsection
