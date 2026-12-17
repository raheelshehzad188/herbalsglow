@extends('admins.master')
@section('theme_settings','is-active')
@section('title','Theme customizer')
@section('page_title','Theme customizer')
@section('page_subtitle', ($schema['theme_name'] ?? ('Theme '.$themeId)).' · '.$store->name)

@section('content')
@if(session('msg'))
    <div class="sa-card" style="margin-bottom:16px">{{ session('msg') }}</div>
@endif

<div class="sa-card" style="margin-bottom:16px">
    <p class="sa-muted">
        Store <strong>{{ $store->name }}</strong> is assigned <strong>{{ $schema['theme_name'] ?? ('Theme '.$themeId) }}</strong>.
        Options below come only from this theme’s <code>settings.json</code>.
        Values are saved for this store (other stores using the same theme keep their own values).
    </p>
    <p class="sa-muted">
        Top homepage slider (carousel): <a href="{{ route('admins.slider') }}">Home slider</a>.
        Jump to: <a href="#group-home1">Home 1</a> · <a href="#group-home2">Home 2</a> · <a href="#group-home3">Home 3</a> · <a href="#group-layout">Active layout</a> · <a href="#group-header">Header</a>.
    </p>
    @if(!empty($schema['error']))
        <p style="color:#b42318">{{ $schema['error'] }}@if($schemaPath) ({{ $schemaPath }})@endif</p>
    @elseif($schemaPath)
        <p class="sa-muted">Schema: <code>{{ $schemaPath }}</code></p>
    @endif
</div>

@if(empty($schema['groups']))
    <div class="sa-card">No customizable fields for this theme.</div>
@else
<div class="sa-card" style="margin-bottom:16px;display:flex;flex-wrap:wrap;gap:8px;align-items:center">
    <span class="sa-muted" style="margin-right:4px">Sections:</span>
    @foreach($schema['groups'] as $jump)
        <a class="sa-btn sa-btn-secondary" href="#group-{{ $jump['id'] ?? '' }}" style="padding:6px 12px;font-size:13px">{{ $jump['label'] ?? $jump['id'] }}</a>
    @endforeach
</div>
<form method="post" action="{{ url('/admin/theme-settings') }}" enctype="multipart/form-data">
    @csrf
    @foreach($schema['groups'] as $group)
        <div class="sa-card" style="margin-bottom:16px;scroll-margin-top:80px" id="group-{{ $group['id'] ?? '' }}">
            <h3>{{ $group['label'] ?? $group['id'] }}</h3>
            @if(!empty($group['description']))
                <p class="sa-muted" style="margin-top:4px">{{ $group['description'] }}</p>
            @endif
            @foreach(($group['fields'] ?? []) as $field)
                @php
                    $key = $field['key'] ?? '';
                    if ($key === '') { continue; }
                    $type = $field['type'] ?? 'boolean';
                    $val = $values[$key] ?? ($field['default'] ?? null);
                    $name = \App\Support\ThemeSettings::formName($key);
                @endphp
                <div style="margin:14px 0;padding-bottom:10px;border-bottom:1px solid #f0f0f0">
                    @if($type === 'boolean')
                        <input type="hidden" name="ts[{{ $name }}]" value="0">
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                            <input type="checkbox" name="ts[{{ $name }}]" value="1" {{ $val ? 'checked' : '' }}>
                            <span>{{ $field['label'] ?? $key }}</span>
                        </label>
                    @elseif($type === 'color')
                        <label>{{ $field['label'] ?? $key }}</label>
                        <input type="color" name="ts[{{ $name }}]" value="{{ $val ?: '#111111' }}" style="display:block;margin-top:6px">
                    @elseif($type === 'select')
                        <label>{{ $field['label'] ?? $key }}</label>
                        <select name="ts[{{ $name }}]" class="form-control" style="max-width:360px;margin-top:6px">
                            @foreach(($field['options'] ?? []) as $optVal => $optLabel)
                                <option value="{{ $optVal }}" {{ (string)$val === (string)$optVal ? 'selected' : '' }}>{{ $optLabel }}</option>
                            @endforeach
                        </select>
                    @elseif($type === 'image')
                        <label>{{ $field['label'] ?? $key }}</label>
                        @if(!empty($val))
                            <div style="margin:8px 0">
                                <img src="{{ storefront_img($val) }}" alt="" style="max-width:220px;max-height:120px;border-radius:8px;object-fit:cover;border:1px solid #eee">
                            </div>
                        @endif
                        <input type="file" name="ts[{{ $name }}]" accept="image/*" class="form-control" style="max-width:420px;margin-top:6px">
                        <small class="sa-muted">Leave empty to keep current image. JPG / PNG / WEBP.</small>
                    @elseif($type === 'repeater')
                        @php
                            $itemFields = $field['item_fields'] ?? [
                                ['key' => 'icon', 'label' => 'Icon', 'type' => 'text'],
                                ['key' => 'text', 'label' => 'Text', 'type' => 'text'],
                            ];
                            $rows = is_array($val) ? $val : [];
                            if ($rows === []) {
                                $emptyRow = [];
                                foreach ($itemFields as $if) {
                                    $emptyRow[$if['key'] ?? ''] = '';
                                }
                                $rows = [$emptyRow];
                            }
                        @endphp
                        <label style="font-weight:600">{{ $field['label'] ?? $key }}</label>
                        @if(!empty($field['description']))
                            <p class="sa-muted" style="margin:4px 0 8px">{{ $field['description'] }}</p>
                        @endif
                        <div class="ts-repeater" data-name="{{ $name }}" data-fields='@json($itemFields)'>
                            <div class="ts-repeater-rows">
                                @foreach($rows as $ri => $row)
                                    <div class="ts-repeater-row" style="display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end;margin-bottom:8px;padding:10px;background:#fafafa;border:1px solid #eee;border-radius:8px">
                                        @foreach($itemFields as $if)
                                            @php $ik = $if['key'] ?? ''; @endphp
                                            <div style="flex:1;min-width:120px">
                                                <label style="font-size:12px;color:#666">{{ $if['label'] ?? $ik }}</label>
                                                <input type="text"
                                                       name="ts[{{ $name }}][{{ $ri }}][{{ $ik }}]"
                                                       value="{{ $row[$ik] ?? '' }}"
                                                       placeholder="{{ $if['placeholder'] ?? '' }}"
                                                       class="form-control"
                                                       style="margin-top:4px">
                                            </div>
                                        @endforeach
                                        <button type="button" class="sa-btn sa-btn-secondary ts-repeater-remove" style="padding:6px 10px">Remove</button>
                                    </div>
                                @endforeach
                            </div>
                            <button type="button" class="sa-btn sa-btn-secondary ts-repeater-add" style="margin-top:4px">+ Add item</button>
                        </div>
                    @elseif($type === 'textarea')
                        <label>{{ $field['label'] ?? $key }}</label>
                        <textarea name="ts[{{ $name }}]" class="form-control" rows="3" style="max-width:520px;margin-top:6px">{{ $val }}</textarea>
                    @else
                        <label>{{ $field['label'] ?? $key }}</label>
                        <input type="text" name="ts[{{ $name }}]" value="{{ $val }}" class="form-control" style="max-width:420px;margin-top:6px">
                    @endif
                </div>
            @endforeach
        </div>
    @endforeach
    <button type="submit" class="sa-btn sa-btn-primary">Save theme settings</button>
</form>
@endif
@endsection

@push('scripts')
<script>
(function () {
    function reindex(root) {
        var name = root.getAttribute('data-name');
        var rows = root.querySelectorAll('.ts-repeater-row');
        rows.forEach(function (row, i) {
            row.querySelectorAll('input[name]').forEach(function (input) {
                var m = input.name.match(/ts\[[^\]]+\]\[\d+\]\[([^\]]+)\]/);
                if (!m) return;
                input.name = 'ts[' + name + '][' + i + '][' + m[1] + ']';
            });
        });
    }

    document.querySelectorAll('.ts-repeater').forEach(function (root) {
        var fields;
        try { fields = JSON.parse(root.getAttribute('data-fields') || '[]'); } catch (e) { fields = []; }
        var rowsWrap = root.querySelector('.ts-repeater-rows');
        var addBtn = root.querySelector('.ts-repeater-add');

        addBtn && addBtn.addEventListener('click', function () {
            var i = rowsWrap.querySelectorAll('.ts-repeater-row').length;
            var name = root.getAttribute('data-name');
            var div = document.createElement('div');
            div.className = 'ts-repeater-row';
            div.style.cssText = 'display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end;margin-bottom:8px;padding:10px;background:#fafafa;border:1px solid #eee;border-radius:8px';
            var html = '';
            fields.forEach(function (f) {
                var k = f.key || '';
                html += '<div style="flex:1;min-width:120px">' +
                    '<label style="font-size:12px;color:#666">' + (f.label || k) + '</label>' +
                    '<input type="text" name="ts[' + name + '][' + i + '][' + k + ']" value="" placeholder="' + (f.placeholder || '') + '" class="form-control" style="margin-top:4px">' +
                    '</div>';
            });
            html += '<button type="button" class="sa-btn sa-btn-secondary ts-repeater-remove" style="padding:6px 10px">Remove</button>';
            div.innerHTML = html;
            rowsWrap.appendChild(div);
        });

        root.addEventListener('click', function (e) {
            var btn = e.target.closest('.ts-repeater-remove');
            if (!btn) return;
            var row = btn.closest('.ts-repeater-row');
            if (!row) return;
            if (rowsWrap.querySelectorAll('.ts-repeater-row').length <= 1) {
                row.querySelectorAll('input').forEach(function (inp) { inp.value = ''; });
                return;
            }
            row.remove();
            reindex(root);
        });
    });
})();
</script>
@endpush
