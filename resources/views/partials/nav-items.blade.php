@php
    $path = $path ?? trim(request()->path(), '/');
@endphp
@foreach($items as $item)
    @php
        $href = $item->href;
        $children = $item->children ?? collect();
        $isActive = false;
        try {
            $itemPath = trim(parse_url($href, PHP_URL_PATH) ?? '', '/');
            $isActive = ($itemPath === $path) || ($itemPath === '' && $path === '');
        } catch (\Throwable $e) {}
    @endphp
    <li class="{{ $children->isNotEmpty() ? 'has-children' : '' }}">
        <a class="{{ $isActive ? 'is-active' : '' }}" href="{{ $href }}" @if($item->target === '_blank') target="_blank" rel="noopener" @endif>{{ $item->title }}</a>
        @if($children->isNotEmpty())
            <ul class="nav__sub">
                @foreach($children as $child)
                    <li><a href="{{ $child->href }}" @if($child->target === '_blank') target="_blank" rel="noopener" @endif>{{ $child->title }}</a></li>
                @endforeach
            </ul>
        @endif
    </li>
@endforeach
