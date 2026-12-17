@extends('admins.master')
@section('title', 'Theme')
@section('page_title', 'Theme')
@section('page_subtitle', 'Colors, active theme and homepage layout')
@section('setting', 'active')

@section('content')
<div class="sa-settings-wrap is-form">
<a class="sa-back-link" href="{{ route('admins.setting') }}">&larr; Settings</a>

<form method="post" action="{{ route('admins.setting.section', 'theme') }}" id="theme-settings-form">
    @csrf
    @if(!empty($edit->id))
        <input type="hidden" name="hidden_id" value="{{ $edit->id }}">
    @endif

    <div class="sa-card">
        <div class="sa-card-head">
            <h3>Colors</h3>
        </div>
        <div class="sa-form-grid sa-form-grid-3">
            <div class="sa-field">
                <label>Primary</label>
                <input type="color" name="primary_color" id="primary_color" value="{{ $edit->primary_color ?? '#db1215' }}">
            </div>
            <div class="sa-field">
                <label>Navigation</label>
                <input type="color" name="navigation_color" id="navigation_color" value="{{ $edit->navigation_color ?? '#000000' }}">
            </div>
            <div class="sa-field">
                <label>Buttons</label>
                <input type="color" name="button_color" value="{{ $edit->button_color ?? '#154880' }}">
            </div>
        </div>
        <div class="sa-form-grid sa-form-grid-2" style="margin-top:12px">
            <div class="sa-color-swatch" id="swatch-primary" style="background:{{ $edit->primary_color ?? '#db1215' }}">Primary</div>
            <div class="sa-color-swatch" id="swatch-nav" style="background:{{ $edit->navigation_color ?? '#000000' }}">Navigation</div>
        </div>
    </div>

    <div class="sa-card">
        <div class="sa-card-head">
            <h3>Storefront theme</h3>
        </div>
        <div class="sa-field">
            <label>Active theme</label>
            <select name="active_theme" id="active_theme">
                @foreach(($themes ?? []) as $tid => $themeMeta)
                    <option value="{{ $tid }}" @if((int)($edit->active_theme ?? 0) === (int)$tid) selected @endif>
                        {{ $themeMeta['name'] }}
                    </option>
                @endforeach
            </select>
            <small>More options: <a href="{{ route('admins.theme_settings') }}">Theme customizer</a></small>
        </div>
        <div class="sa-field" id="theme-home-layout-row">
            <label>Active homepage</label>
            <select name="home_layout" id="home_layout">
                @foreach(($themes ?? []) as $tid => $themeMeta)
                    @foreach(($themeMeta['homes'] ?? [1 => 'Default']) as $hid => $hlabel)
                        <option value="{{ $hid }}" data-theme="{{ $tid }}"
                            @if((int)($edit->home_layout ?? 0) === (int)$hid && (int)($edit->active_theme ?? 0) === (int)$tid) selected @endif>
                            {{ $hlabel }}
                        </option>
                    @endforeach
                @endforeach
            </select>
        </div>
        <div class="sa-field">
            <label>Theme style</label>
            <select name="theme_style">
                @foreach(['default' => 'Default', 'modern' => 'Modern', 'classic' => 'Classic', 'minimal' => 'Minimal'] as $val => $label)
                    <option value="{{ $val }}" @if(($edit->theme_style ?? '') === $val) selected @endif>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="sa-form-footer">
        <button type="submit" class="sa-btn sa-btn-primary">Save</button>
        <a href="{{ route('admins.setting') }}" class="sa-btn sa-btn-secondary">Cancel</a>
        <a href="{{ route('admins.theme_settings') }}" class="sa-btn sa-btn-secondary">Open customizer</a>
    </div>
</form>
</div>
@endsection

@push('scripts')
<script>
$('#primary_color').on('input change', function () {
    $('#swatch-primary').css('background', $(this).val());
});
$('#navigation_color').on('input change', function () {
    $('#swatch-nav').css('background', $(this).val());
});
function filterHomes() {
    var theme = $('#active_theme').val();
    var $opts = $('#home_layout option');
    $opts.hide();
    var $visible = $opts.filter('[data-theme="' + theme + '"]');
    $visible.show();
    if ($visible.filter(':selected').length === 0) {
        $visible.first().prop('selected', true);
    }
    $('#theme-home-layout-row').toggle($visible.length > 1);
}
$('#active_theme').on('change', filterHomes);
filterHomes();
</script>
@endpush
