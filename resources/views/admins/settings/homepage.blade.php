@extends('admins.master')
@section('title', 'Home page')
@section('page_title', 'Home page')
@section('page_subtitle', ($themeId ?? 0) === 5 ? 'Edit the text and images showing on the homepage' : 'Home images, footer and newsletter content')
@section('setting', 'active')

@section('content')
<div class="sa-settings-wrap is-form">
<a class="sa-back-link" href="{{ route('admins.setting') }}">&larr; Settings</a>

<form method="post" action="{{ route('admins.setting.section', 'homepage') }}" enctype="multipart/form-data" id="homepage-settings-form">
    @csrf
    @if(!empty($edit->id))
        <input type="hidden" name="hidden_id" value="{{ $edit->id }}">
    @endif

    @if(($themeId ?? 0) === 5)
        <p class="sa-muted" style="margin-bottom:16px">Current homepage content is filled in below, with the live image as preview. Change the text or upload a new image, then save. Category photos are edited under Categories, and products under Products. <a href="{{ url('/') }}" target="_blank">View homepage</a></p>
        @foreach(($themeSchema['groups'] ?? []) as $group)
            <div class="sa-card" style="margin-bottom:16px">
                <div class="sa-card-head">
                    <h3>{{ $group['label'] ?? '' }}</h3>
                    @if(!empty($group['description']))<small>{{ $group['description'] }}</small>@endif
                </div>
                <div class="sa-form-grid sa-form-grid-2">
                    @foreach(($group['fields'] ?? []) as $field)
                        @php
                            $key = $field['key'] ?? '';
                            if ($key === '') continue;
                            $type = $field['type'] ?? 'text';
                            $val = $themeValues[$key] ?? ($field['default'] ?? '');
                            $name = \App\Support\ThemeSettings::formName($key);
                        @endphp
                        <div class="sa-field">
                            <label>{{ $field['label'] ?? $key }}</label>
                            @if($type === 'boolean')
                                <input type="hidden" name="ts[{{ $name }}]" value="0">
                                <label class="sa-flag" style="display:inline-flex;align-items:center;gap:8px;margin:8px 0 0;">
                                    <input type="checkbox" name="ts[{{ $name }}]" value="1" {{ filter_var($val, FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' }}>
                                    Active
                                </label>
                                <small class="sa-muted">Turn off to hide this block on the homepage.</small>
                            @elseif($type === 'image')
                                @if(!empty($val))
                                    <img class="setting-preview" src="{{ storefront_img($val) }}" alt="" style="max-width:220px;max-height:120px;object-fit:cover;border-radius:8px;margin:8px 0;display:block;border:1px solid #eee">
                                @endif
                                <input type="file" name="ts[{{ $name }}]" accept="image/*" onchange="readURL(this)">
                                <small>Leave empty to keep this image.</small>
                            @elseif($type === 'textarea')
                                <textarea name="ts[{{ $name }}]" rows="4" class="form-control">{{ $val }}</textarea>
                            @else
                                <input type="text" name="ts[{{ $name }}]" value="{{ $val }}" class="form-control">
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    @else
    <div class="sa-card">
        <div class="sa-card-head">
            <h3>Home images</h3>
            <small>Upload optional banners / blocks used by older themes</small>
        </div>
        <div class="sa-form-grid sa-form-grid-2">
            @php
                $blocks = [
                    ['homepage_image_one', 'homepage_img1d', 'Home image 1'],
                    ['homepage_image_two', 'homepage_img2d', 'Home image 2'],
                    ['homepage_image_3', 'homepage_img3d', 'Home image 3'],
                    ['homepage_image_4', 'homepage_img4d', 'Home image 4'],
                    ['homepage_image_5', 'homepage_img5d', 'Home image 5'],
                    ['homepage_image_6', 'homepage_img6d', 'Feature products detail'],
                ];
            @endphp
            @foreach($blocks as [$imgField, $detailField, $label])
                @php $imgPath = $edit->{$imgField} ?? null; @endphp
                <div class="sa-field">
                    <label>{{ $label }}</label>
                    <input type="file" name="{{ $imgField }}" accept="image/*" onchange="readURL(this)">
                    <img class="setting-preview" src="{{ $imgPath ? asset($imgPath) : '' }}" alt=""
                         style="{{ $imgPath ? 'max-width:140px;margin-top:8px;display:block;' : 'display:none;max-width:140px;margin-top:8px;' }}">
                    <label style="margin-top:10px">Detail</label>
                    <textarea class="summernote" name="{{ $detailField }}" rows="4">{!! $edit->{$detailField} ?? '' !!}</textarea>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    <div class="sa-card">
        <div class="sa-card-head">
            <h3>Footer & newsletter</h3>
        </div>
        <div class="sa-field">
            <label>Address</label>
            <textarea class="summernote" name="homepage_footer" rows="4">{!! $edit->homepage_footer ?? '' !!}</textarea>
        </div>
        <div class="sa-field">
            <label>Footer text</label>
            <textarea class="summernote" name="footer" rows="4">{!! $edit->footer_text ?? '' !!}</textarea>
        </div>
        <div class="sa-field">
            <label>Newsletter text</label>
            <textarea class="summernote" name="news_text" rows="4">{!! $edit->news_text ?? '' !!}</textarea>
        </div>
    </div>

    <div class="sa-form-footer">
        <button type="submit" class="sa-btn sa-btn-primary">Save</button>
        <a href="{{ route('admins.setting') }}" class="sa-btn sa-btn-secondary">Cancel</a>
    </div>
</form>
</div>
@endsection

@push('scripts')
<script>
function readURL(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function (e) {
            $(input).closest('.sa-field').find('img.setting-preview').attr('src', e.target.result).show();
        };
        reader.readAsDataURL(input.files[0]);
    }
}
$('#homepage-settings-form').on('submit', function () {
    if ($.fn.summernote) {
        $(this).find('.summernote').each(function () {
            try { $(this).val($(this).summernote('code')); } catch (e) {}
        });
    }
});
</script>
@endpush
