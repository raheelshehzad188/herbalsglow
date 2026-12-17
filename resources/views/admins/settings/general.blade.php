@extends('admins.master')
@section('title', 'General')
@section('page_title', 'General')
@section('page_subtitle', 'Store name, contact, logos and shipping')
@section('setting', 'active')

@section('content')
<div class="sa-settings-wrap is-form">
<a class="sa-back-link" href="{{ route('admins.setting') }}">&larr; Settings</a>

<form method="post" action="{{ route('admins.setting.section', 'general') }}" enctype="multipart/form-data">
    @csrf
    @if(!empty($edit->id))
        <input type="hidden" name="hidden_id" value="{{ $edit->id }}">
    @endif

    <div class="sa-card">
        <div class="sa-card-head">
            <h3>Store details</h3>
        </div>
        <div class="sa-form-grid sa-form-grid-2">
            <div class="sa-field">
                <label>Site title</label>
                <input type="text" name="site_title" value="{{ $edit->site_title ?? '' }}" required>
            </div>
            <div class="sa-field">
                <label>Shipping charges</label>
                <input type="text" name="shipping_charges" value="{{ $edit->shipping_charges ?? '' }}" required>
            </div>
            <div class="sa-field">
                <label>Email</label>
                <input type="text" name="email" value="{{ $edit->email ?? '' }}" required>
            </div>
            <div class="sa-field">
                <label>Phone</label>
                <input type="text" name="phone" value="{{ $edit->phone ?? '' }}" required>
            </div>
            <div class="sa-field">
                <label>WhatsApp number</label>
                <input type="text" name="whatsapp" value="{{ $edit->whatsapp ?? '' }}" placeholder="923001234567">
                <small style="display:block;margin-top:6px;color:#6e6d79;">Footer WhatsApp icon opens this number. Prefer country code without + (e.g. 923001234567). Empty = store phone is used.</small>
            </div>
            <div class="sa-field">
                <label>Direction link</label>
                <input type="text" name="dir_link" value="{{ $edit->dir_link ?? '' }}">
            </div>
            <div class="sa-field">
                <label>Track order link</label>
                <input type="text" name="track_order_link" value="{{ $edit->track_order_link ?? '' }}">
            </div>
            <div class="sa-field">
                <label>About us link</label>
                <input type="text" name="about_us_link" value="{{ $edit->about_us_link ?? '' }}">
            </div>
            <div class="sa-field">
                <label>Contact us link</label>
                <input type="text" name="contact_us_link" value="{{ $edit->contact_us_link ?? '' }}">
            </div>
            <div class="sa-field" style="grid-column:1/-1">
                <label>Welcome / marquee message</label>
                <input type="text" name="welcome_message" value="{{ $edit->welcome_message ?? '' }}">
            </div>
        </div>
    </div>

    <div class="sa-card">
        <div class="sa-card-head">
            <h3>Top bar</h3>
            <small>The dark strip above the logo: delivery, original products, and cash on delivery</small>
        </div>
        <div class="sa-form-grid">
            <div class="sa-field">
                <label>Line 1</label>
                <input type="text" name="topbar_1" value="{{ $edit->topbar_1 ?? 'Free Delivery Across Pakistan' }}" maxlength="120">
            </div>
            <div class="sa-field">
                <label>Line 2</label>
                <input type="text" name="topbar_2" value="{{ $edit->topbar_2 ?? '100% Original Products' }}" maxlength="120">
            </div>
            <div class="sa-field">
                <label>Line 3</label>
                <input type="text" name="topbar_3" value="{{ $edit->topbar_3 ?? 'Cash on Delivery' }}" maxlength="120">
            </div>
        </div>
    </div>

    <div class="sa-card">
        <div class="sa-card-head">
            <h3>Logos</h3>
            <small>Used in header, favicon and emails</small>
        </div>
        <div class="sa-form-grid sa-form-grid-3">
            @foreach([
                ['logo1', 'Favicon', $edit->logo1 ?? ''],
                ['wlogo', 'White logo', $edit->wlogo ?? ''],
                ['logo', 'Header logo', $edit->logo ?? ''],
            ] as [$name, $label, $path])
            <div class="sa-field sa-logo-upload">
                <label>{{ $label }}</label>
                <input type="file" name="{{ $name }}" accept="image/*" onchange="readURL(this)">
                <img class="setting-preview" src="{{ $path ? img_url($path) : '' }}" alt=""
                     style="{{ $path ? 'max-width:120px;margin-top:8px;display:block;' : 'display:none;max-width:120px;margin-top:8px;' }}{{ $name === 'wlogo' ? 'background:#333;padding:6px;' : '' }}">
            </div>
            @endforeach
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
</script>
@endpush
