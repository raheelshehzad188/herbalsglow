@extends('admins.master')
@section('title','Apps & Integrations')
@section('integrations_active','active')
@section('content')
@php
    $metaConnected = $meta && ($meta->is_enabled ?? false) && ($meta->hasAccessToken() || !empty($meta->connected_at));
    $tiktokConnected = $tiktok && ($tiktok->is_enabled ?? false) && ($tiktok->hasAccessToken() || !empty($tiktok->connected_at));
    $metaReady = !empty($oauth['meta']['is_configured']);
    $tiktokReady = !empty($oauth['tiktok']['is_configured']);
@endphp
<div class="wrapper wrapper-content animated fadeInRight">
    <div class="sa-page-head">
        <div>
            <h2 class="sa-h2">Apps</h2>
            <p class="sa-muted">Ek click se Meta / TikTok connect — token auto. Manual IDs neeche guide mein.</p>
        </div>
    </div>

    @if(!$store)
        <div class="sa-card"><p>No store linked. Super Admin pehle store assign kare.</p></div>
    @else
        <p class="sa-muted" style="margin-bottom:14px;">Store: <strong>{{ $store->name }}</strong></p>

        <div class="sa-card" style="margin-bottom:16px;">
            <div class="sa-card-head"><h3>Recommended flow</h3></div>
            <ol class="imp-howto" style="margin:0;">
                <li>Super Admin → <strong>Meta &amp; TikTok Apps</strong> pe App ID / Secret save ho (warna Connect grey rahega).</li>
                <li>Neeche <strong>Connect with Meta</strong> / <strong>Connect with TikTok</strong> dabao → Facebook / TikTok login allow.</li>
                <li>Pixel / Catalog ID auto-fill check karo; empty hon to guide se paste → <strong>Save integrations</strong>.</li>
            </ol>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="sa-card">
                    <div class="sa-card-head" style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                        <h3 style="margin:0;">Meta / Facebook</h3>
                        <span class="sa-badge {{ $metaConnected ? '' : 'is-draft' }}">{{ $metaConnected ? 'Connected' : 'Not connected' }}</span>
                    </div>

                    @if(!$store->meta_enabled)
                        <p class="text-danger" style="margin:0;">Super Admin ne Meta is store ke liye disable rakha hai (Stores → Edit).</p>
                    @else
                        <p class="sa-muted" style="font-size:13px;margin:0 0 12px;">
                            Catalog sync + Conversion API (CAPI). <strong>Connect with Meta</strong> best hai — access token khud save hota hai.
                        </p>

                        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
                            @if($metaReady)
                                <a class="sa-btn sa-btn-primary" href="{{ route('integrations.meta.connect') }}">
                                    {{ $metaConnected ? 'Reconnect with Meta' : 'Connect with Meta' }}
                                </a>
                            @else
                                <button type="button" class="sa-btn sa-btn-secondary" disabled>Connect with Meta</button>
                                <span class="sa-muted" style="font-size:12px;align-self:center;">Pehle Super Admin → Meta &amp; TikTok Apps</span>
                            @endif
                            @if($metaConnected)
                                <form method="post" action="{{ route('integrations.disconnect', 'meta') }}" onsubmit="return confirm('Disconnect Meta?');">
                                    @csrf
                                    <button class="sa-btn sa-btn-danger" type="submit">Disconnect</button>
                                </form>
                            @endif
                        </div>

                        @if($metaConnected)
                            <p class="sa-muted" style="font-size:12px;margin:0;">
                                Connected {{ optional($meta->connected_at)->diffForHumans() }}.
                                Neeche Pixel / Catalog confirm karke Save dabao.
                            </p>
                        @endif
                    @endif
                </div>
            </div>

            <div class="col-md-6">
                <div class="sa-card">
                    <div class="sa-card-head" style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                        <h3 style="margin:0;">TikTok</h3>
                        <span class="sa-badge {{ $tiktokConnected ? '' : 'is-draft' }}">{{ $tiktokConnected ? 'Connected' : 'Not connected' }}</span>
                    </div>

                    @if(!$store->tiktok_enabled)
                        <p class="text-danger" style="margin:0;">Super Admin ne TikTok is store ke liye disable rakha hai (Stores → Edit).</p>
                    @else
                        <p class="sa-muted" style="font-size:13px;margin:0 0 12px;">
                            Catalog + Events API. <strong>Connect with TikTok</strong> se token auto milta hai.
                        </p>

                        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
                            @if($tiktokReady)
                                <a class="sa-btn sa-btn-primary" href="{{ route('integrations.tiktok.connect') }}">
                                    {{ $tiktokConnected ? 'Reconnect with TikTok' : 'Connect with TikTok' }}
                                </a>
                            @else
                                <button type="button" class="sa-btn sa-btn-secondary" disabled>Connect with TikTok</button>
                                <span class="sa-muted" style="font-size:12px;align-self:center;">Pehle Super Admin → Meta &amp; TikTok Apps</span>
                            @endif
                            @if($tiktokConnected)
                                <form method="post" action="{{ route('integrations.disconnect', 'tiktok') }}" onsubmit="return confirm('Disconnect TikTok?');">
                                    @csrf
                                    <button class="sa-btn sa-btn-danger" type="submit">Disconnect</button>
                                </form>
                            @endif
                        </div>

                        @if($tiktokConnected)
                            <p class="sa-muted" style="font-size:12px;margin:0;">
                                Connected {{ optional($tiktok->connected_at)->diffForHumans() }}.
                                Pixel / Catalog empty hon to guide se add karo.
                            </p>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        <form method="post" action="{{ url('/admin/integrations') }}">
            @csrf
            <div class="row">
                <div class="col-md-6">
                    <div class="sa-card">
                        <h3>Meta settings</h3>
                        @if($store->meta_enabled)
                            <label class="sa-check"><input type="checkbox" name="meta_enabled" value="1" @if($meta->is_enabled ?? false) checked @endif> Enabled</label>
                            <label class="sa-check"><input type="checkbox" name="meta_catalog" value="1" @if($meta->catalog_enabled ?? false) checked @endif> Catalog sync</label>
                            <label class="sa-check"><input type="checkbox" name="meta_events" value="1" @if($meta->events_enabled ?? false) checked @endif> Events / Pixel (CAPI)</label>

                            <div class="sa-field">
                                <label>Access token <small>(Connect se auto — ya manually paste)</small></label>
                                <input class="form-control" type="password" name="meta_access_token" placeholder="{{ $metaConnected ? 'Saved — leave blank to keep' : 'EAAB… System User / Graph token' }}" autocomplete="new-password">
                            </div>
                            <div class="sa-field">
                                <label>Pixel ID</label>
                                <input class="form-control" type="text" name="meta_pixel_id" value="{{ $meta->pixel_id ?? '' }}" placeholder="e.g. 123456789012345">
                                <small>Events Manager → Data Sources → Pixel → Settings → Pixel ID</small>
                            </div>
                            <div class="sa-field">
                                <label>Catalog ID</label>
                                <input class="form-control" type="text" name="meta_catalog_id" value="{{ $meta->catalog_id ?? '' }}" placeholder="Commerce Manager catalog ID">
                                <small>Commerce Manager → Catalog → Settings → Catalog ID</small>
                            </div>
                            <div class="sa-field">
                                <label>Ad account ID</label>
                                <input class="form-control" type="text" name="meta_ad_account_id" value="{{ $meta->ad_account_id ?? '' }}" placeholder="Without act_ prefix">
                                <small>Ads Manager URL: <code>act=XXXXXXXX</code> — sirf number</small>
                            </div>
                        @else
                            <p class="sa-muted">Disabled by Super Admin.</p>
                        @endif
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="sa-card">
                        <h3>TikTok settings</h3>
                        @if($store->tiktok_enabled)
                            <label class="sa-check"><input type="checkbox" name="tiktok_enabled" value="1" @if($tiktok->is_enabled ?? false) checked @endif> Enabled</label>
                            <label class="sa-check"><input type="checkbox" name="tiktok_catalog" value="1" @if($tiktok->catalog_enabled ?? false) checked @endif> Catalog sync</label>
                            <label class="sa-check"><input type="checkbox" name="tiktok_events" value="1" @if($tiktok->events_enabled ?? false) checked @endif> Events API</label>

                            <div class="sa-field">
                                <label>Access token <small>(Connect se auto — ya manually paste)</small></label>
                                <input class="form-control" type="password" name="tiktok_access_token" placeholder="{{ $tiktokConnected ? 'Saved — leave blank to keep' : 'Access token' }}" autocomplete="new-password">
                            </div>
                            <div class="sa-field">
                                <label>Pixel ID / Pixel code</label>
                                <input class="form-control" type="text" name="tiktok_pixel_id" value="{{ $tiktok->pixel_id ?? '' }}" placeholder="TikTok Pixel code">
                                <small>Ads → Assets → Events → Web Events → Pixel → Pixel Code</small>
                            </div>
                            <div class="sa-field">
                                <label>Catalog ID</label>
                                <input class="form-control" type="text" name="tiktok_catalog_id" value="{{ $tiktok->catalog_id ?? '' }}">
                                <small>Ads → Assets → Catalogs → open catalog → Catalog ID</small>
                            </div>
                            <div class="sa-field">
                                <label>Advertiser / Ad account ID</label>
                                <input class="form-control" type="text" name="tiktok_ad_account_id" value="{{ $tiktok->ad_account_id ?? '' }}">
                                <small>Ads Manager account switcher / Business Center → Advertiser ID</small>
                            </div>
                        @else
                            <p class="sa-muted">Disabled by Super Admin.</p>
                        @endif
                    </div>
                </div>
            </div>
            <button class="sa-btn sa-btn-primary" type="submit">Save integrations</button>
        </form>

        <div class="row" style="margin-top:18px;">
            <div class="col-md-6">
                <div class="sa-card">
                    <h3>Meta actions</h3>
                    <form method="post" action="{{ url('/admin/integrations/meta/sync-catalog') }}" style="display:inline-block;margin-right:8px;">@csrf<button class="sa-btn sa-btn-secondary" type="submit">Sync catalog now</button></form>
                    <form method="post" action="{{ url('/admin/integrations/meta/test-event') }}" style="display:inline-block;">@csrf<button class="sa-btn sa-btn-secondary" type="submit">Send test PageView</button></form>
                </div>
            </div>
            <div class="col-md-6">
                <div class="sa-card">
                    <h3>TikTok actions</h3>
                    <form method="post" action="{{ url('/admin/integrations/tiktok/sync-catalog') }}" style="display:inline-block;margin-right:8px;">@csrf<button class="sa-btn sa-btn-secondary" type="submit">Sync catalog now</button></form>
                    <form method="post" action="{{ url('/admin/integrations/tiktok/test-event') }}" style="display:inline-block;">@csrf<button class="sa-btn sa-btn-secondary" type="submit">Send test Pageview</button></form>
                </div>
            </div>
        </div>

        <div class="row" style="margin-top:18px;">
            <div class="col-md-6">
                <div class="sa-card">
                    <div class="sa-card-head"><h3>Meta — credentials kahan se?</h3></div>
                    <ol class="imp-howto" style="margin:0;">
                        <li><strong>Best (1 click):</strong> upar <em>Connect with Meta</em> → Facebook account allow → token auto. Super Admin pehle Meta App ID/Secret save kare.</li>
                        <li><strong>Pixel ID:</strong> <a href="https://business.facebook.com/events_manager2" target="_blank" rel="noopener">Events Manager</a> → left <em>Data sources</em> → apna Pixel → <em>Settings</em> → <em>Pixel ID</em> (15–16 digit number).</li>
                        <li><strong>Catalog ID:</strong> <a href="https://business.facebook.com/commerce" target="_blank" rel="noopener">Commerce Manager</a> → Catalog select → ⚙️ Settings → <em>Catalog ID</em>.</li>
                        <li><strong>Access token (manual):</strong>
                            <ul>
                                <li><a href="https://business.facebook.com/settings/system-users" target="_blank" rel="noopener">Business Settings → System users</a> → Generate new token — permissions: <code>ads_management</code>, <code>catalog_management</code>, <code>business_management</code>, <code>ads_read</code></li>
                                <li>Ya <a href="https://developers.facebook.com/tools/explorer/" target="_blank" rel="noopener">Graph API Explorer</a> → User/Page token (testing only)</li>
                            </ul>
                        </li>
                        <li><strong>Ad account ID:</strong> Ads Manager open → browser URL mein <code>act=123456789</code> — sirf number copy (<code>act_</code> mat likho).</li>
                        <li><strong>CAPI:</strong> Events on + Pixel ID + token. <strong>Catalog sync:</strong> Catalog ID + token.</li>
                    </ol>
                </div>
            </div>
            <div class="col-md-6">
                <div class="sa-card">
                    <div class="sa-card-head"><h3>TikTok — credentials kahan se?</h3></div>
                    <ol class="imp-howto" style="margin:0;">
                        <li><strong>Best (1 click):</strong> upar <em>Connect with TikTok</em> → TikTok Ads / Business login → token auto. Super Admin pehle TikTok App ID/Secret save kare.</li>
                        <li><strong>Pixel code:</strong> <a href="https://ads.tiktok.com/i18n/events_manager" target="_blank" rel="noopener">TikTok Events Manager</a> → Web Events → Pixel → <em>Pixel Code</em> / ID copy.</li>
                        <li><strong>Catalog ID:</strong> Ads Manager → <em>Assets</em> → <em>Catalogs</em> → catalog open → Catalog ID (settings / URL).</li>
                        <li><strong>Access token (manual):</strong> <a href="https://business-api.tiktok.com/portal" target="_blank" rel="noopener">Marketing API Portal</a> → My Apps → app → Access Token generate (Events + Catalog scopes). Long-lived token Events Manager → Settings mein bhi mil sakta hai.</li>
                        <li><strong>Advertiser ID:</strong> Ads Manager top-left account name → Account ID / Advertiser ID; ya Business Center → Advertiser.</li>
                        <li><strong>Events API:</strong> Pixel + token. <strong>Catalog sync:</strong> Catalog ID + token + Advertiser ID.</li>
                    </ol>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
