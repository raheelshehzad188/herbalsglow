@extends('superadmin.layout')
@section('title', 'Meta & TikTok Apps')
@section('page_title', 'Meta & TikTok Apps')
@section('page_subtitle', 'Platform developer apps — ek dafa setup, har store pe Connect button')
@section('nav_integration_apps', 'is-active')

@section('content')
<div class="sa-card" style="margin-bottom:16px;">
    <div class="sa-card-head"><h3>Kaise kaam karta hai?</h3></div>
    <ol class="imp-howto" style="margin:0;">
        <li><strong>Yahan (Super Admin):</strong> Meta + TikTok developer App ID / Secret save karo — ye platform-wide hain.</li>
        <li><strong>Store enable:</strong> Stores → edit store → Meta / TikTok toggle on.</li>
        <li><strong>Store Admin → Apps:</strong> sirf <em>Connect with Meta</em> / <em>Connect with TikTok</em> pe click — Facebook / TikTok login, token auto save.</li>
        <li>Manual token paste optional hai (agar OAuth nahi chahiye).</li>
    </ol>
</div>

<form method="post" action="{{ route('superadmin.integration_apps.save') }}">
    @csrf

    <div class="sa-card">
        <div class="sa-card-head">
            <h3>Meta (Facebook) developer app</h3>
            <span class="sa-badge {{ $apps['meta']['is_configured'] ? '' : 'is-draft' }}">
                {{ $apps['meta']['is_configured'] ? 'Ready for Connect' : 'Not configured' }}
            </span>
        </div>
        <div class="sa-form-grid sa-form-grid-2">
            <div class="sa-field">
                <label>App ID</label>
                <input type="text" name="meta_app_id" value="{{ $apps['meta']['app_id'] }}" placeholder="123456789012345" autocomplete="off">
                <small>Meta for Developers → App → Settings → Basic → App ID</small>
            </div>
            <div class="sa-field">
                <label>App Secret {{ $apps['meta']['has_secret'] ? '(saved — leave blank to keep)' : '' }}</label>
                <input type="password" name="meta_app_secret" value="" placeholder="{{ $apps['meta']['has_secret'] ? '••••••••' : 'App secret' }}" autocomplete="new-password">
                <small>Same page → App Secret → Show → copy</small>
            </div>
            <div class="sa-field" style="grid-column:1/-1;">
                <label>Valid OAuth Redirect URI (Meta app mein bilkul yehi paste karo)</label>
                <input type="text" readonly value="{{ $apps['meta']['redirect_uri'] }}" onclick="this.select()" style="background:#f6f6f7;cursor:copy;">
                <small>Scopes: <code>{{ implode(', ', $apps['meta']['scopes']) }}</code> — Facebook Login → Settings → Valid OAuth Redirect URIs</small>
            </div>
        </div>
    </div>

    <div class="sa-card">
        <div class="sa-card-head">
            <h3>TikTok developer app</h3>
            <span class="sa-badge {{ $apps['tiktok']['is_configured'] ? '' : 'is-draft' }}">
                {{ $apps['tiktok']['is_configured'] ? 'Ready for Connect' : 'Not configured' }}
            </span>
        </div>
        <div class="sa-form-grid sa-form-grid-2">
            <div class="sa-field">
                <label>App ID</label>
                <input type="text" name="tiktok_app_id" value="{{ $apps['tiktok']['app_id'] }}" placeholder="TikTok App ID" autocomplete="off">
                <small>Marketing API Portal → My Apps → App ID</small>
            </div>
            <div class="sa-field">
                <label>App Secret {{ $apps['tiktok']['has_secret'] ? '(saved — leave blank to keep)' : '' }}</label>
                <input type="password" name="tiktok_app_secret" value="" placeholder="{{ $apps['tiktok']['has_secret'] ? '••••••••' : 'Secret' }}" autocomplete="new-password">
                <small>Same app → Secret / App Secret</small>
            </div>
            <div class="sa-field" style="grid-column:1/-1;">
                <label>Redirect URL (TikTok app mein bilkul yehi paste karo)</label>
                <input type="text" readonly value="{{ $apps['tiktok']['redirect_uri'] }}" onclick="this.select()" style="background:#f6f6f7;cursor:copy;">
                <small>App settings → Redirect URL / Callback URL</small>
            </div>
        </div>
    </div>

    <button class="sa-btn sa-btn-primary" type="submit">Save app credentials</button>
</form>

<div class="sa-card" style="margin-top:16px;">
    <div class="sa-card-head"><h3>Meta — App ID / Secret kahan se nikalen?</h3></div>
    <ol class="imp-howto" style="margin:0;">
        <li>Open <a href="https://developers.facebook.com/apps/" target="_blank" rel="noopener">developers.facebook.com/apps</a> (Meta for Developers).</li>
        <li><strong>Create App</strong> → type <strong>Business</strong> (ya Other → Business) → app name + Business Portfolio select.</li>
        <li>App dashboard pe <strong>Add products</strong>:
            <ul>
                <li><strong>Facebook Login for Business</strong> (OAuth / Connect button ke liye)</li>
                <li><strong>Marketing API</strong> (ads + catalogs ke liye, agar list mein ho)</li>
            </ul>
        </li>
        <li><strong>App settings → Basic</strong>:
            <ul>
                <li><strong>App ID</strong> copy → upar field mein paste</li>
                <li><strong>App Secret</strong> → Show → copy → upar Secret field</li>
            </ul>
        </li>
        <li><strong>Facebook Login → Settings</strong> → <em>Valid OAuth Redirect URIs</em> mein is page wala Redirect URI <strong>exact</strong> paste (http/https + trailing slash mismatch mat do).</li>
        <li>Use cases / App Review: scopes request karo jo upar listed hain (<code>ads_management</code>, <code>catalog_management</code>, <code>business_management</code>, …). Development mode mein app admins/testers se Connect chal sakta hai.</li>
        <li>Is page pe <strong>Save app credentials</strong> → phir Store Admin → <strong>Apps</strong> → <strong>Connect with Meta</strong>.</li>
    </ol>
</div>

<div class="sa-card" style="margin-top:16px;">
    <div class="sa-card-head"><h3>TikTok — App ID / Secret kahan se nikalen?</h3></div>
    <ol class="imp-howto" style="margin:0;">
        <li>Open <a href="https://business-api.tiktok.com/portal/apps" target="_blank" rel="noopener">TikTok Marketing API → My Apps</a> (ads.tiktok.com Business account se login).</li>
        <li><strong>Create app</strong> (Marketing API / Ads) — app name + company details.</li>
        <li>App detail page se <strong>App ID</strong> aur <strong>Secret</strong> copy → upar fields.</li>
        <li><strong>Redirect URL</strong> / Callback mein is page wala TikTok Redirect URI exact paste.</li>
        <li>Permissions / scopes enable karo jo chahiye: Ads management, Catalog Management, Pixel / Events (jo portal dikhaye).</li>
        <li>App approve / sandbox rules follow karo (region ke hisaab se review lag sakta hai).</li>
        <li>Yahan <strong>Save</strong> → Store Admin → Apps → <strong>Connect with TikTok</strong>.</li>
    </ol>
</div>

<div class="sa-card" style="margin-top:16px;">
    <div class="sa-card-head"><h3>Store Admin pe Connect ke baad IDs</h3></div>
    <p class="sa-muted" style="margin:0 0 8px;font-size:13px;">OAuth token auto save hota hai. Pixel / Catalog kabhi empty reh sakte hain — ye IDs store Apps page pe manually confirm kar sakte ho:</p>
    <ul class="imp-howto" style="margin:0;padding-left:1.2rem;">
        <li><strong>Meta Pixel ID:</strong> <a href="https://business.facebook.com/events_manager" target="_blank" rel="noopener">Events Manager</a> → Data sources → Pixel → Settings</li>
        <li><strong>Meta Catalog ID:</strong> <a href="https://business.facebook.com/commerce" target="_blank" rel="noopener">Commerce Manager</a> → Catalog → Settings</li>
        <li><strong>TikTok Pixel:</strong> Ads → Assets → Events → Web → Pixel Code</li>
        <li><strong>TikTok Catalog:</strong> Ads → Assets → Catalogs → Catalog ID</li>
    </ul>
</div>
@endsection
