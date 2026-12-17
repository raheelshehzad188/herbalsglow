@extends('superadmin.layout')
@section('title', 'Google Search Console')
@section('page_title', 'Google Search Console')
@section('page_subtitle', 'Platform SEO API — credentials stay server-side')
@section('nav_gsc', 'is-active')

@section('content')
@php
    $status = $gsc['status'] ?? 'not_connected';
    $badgeClass = $status === 'connected' ? '' : ($status === 'error' ? 'is-danger' : 'is-draft');
    $statusLabel = [
        'connected' => 'Connected',
        'not_connected' => 'Not Connected',
        'error' => 'Error',
    ][$status] ?? ucfirst(str_replace('_', ' ', $status));
@endphp

@if(Session::has('msg'))
    {{-- flash already shown in layout --}}
@endif

<div class="sa-card">
    <div class="sa-card-head">
        <h3>Google Search Console Connection</h3>
        <span class="sa-badge {{ $badgeClass }}">{{ $statusLabel }}</span>
    </div>
    <div class="sa-form-grid sa-form-grid-2" style="margin-bottom:14px;">
        <div>
            <div class="sa-muted" style="font-size:12px;text-transform:uppercase;font-weight:700;letter-spacing:.04em;">Connected account</div>
            <div style="font-weight:600;margin-top:4px;">{{ $gsc['connected_email'] ?: '—' }}</div>
        </div>
        <div>
            <div class="sa-muted" style="font-size:12px;text-transform:uppercase;font-weight:700;letter-spacing:.04em;">Connected at</div>
            <div style="font-weight:600;margin-top:4px;">{{ $gsc['connected_at'] ?: '—' }}</div>
        </div>
    </div>
    @if(!empty($gsc['last_error']))
        <div class="sa-alert sa-alert-error" style="margin:0 0 14px;">{{ $gsc['last_error'] }}</div>
    @endif
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        @if($gsc['is_configured'])
            <a href="{{ route('superadmin.gsc.connect') }}" class="sa-btn sa-btn-primary">
                {{ $gsc['is_connected'] ? 'Reconnect Google' : 'Connect Google Search Console' }}
            </a>
        @endif
        <button type="button" class="sa-btn sa-btn-secondary" id="gsc-test-btn">Test Connection</button>
        @if($gsc['is_connected'] || ($gsc['status'] ?? '') === 'error')
            <form method="post" action="{{ route('superadmin.gsc.disconnect') }}" onsubmit="return confirm('Disconnect Google Search Console?');">
                @csrf
                <button type="submit" class="sa-btn sa-btn-danger">Disconnect</button>
            </form>
        @endif
    </div>
    <p id="gsc-test-result" class="sa-muted" style="margin:12px 0 0;font-size:13px;"></p>
</div>

<form method="post" action="{{ route('superadmin.gsc.save') }}">
    @csrf
    <div class="sa-card">
        <div class="sa-card-head"><h3>OAuth credentials</h3><small>Super Admin only — never shown to store admins</small></div>
        <div class="sa-form-grid sa-form-grid-2">
            <div class="sa-field">
                <label>Google Client ID</label>
                <input type="text" name="client_id" value="{{ $gsc['client_id'] }}" placeholder="xxxx.apps.googleusercontent.com" autocomplete="off">
            </div>
            <div class="sa-field">
                <label>Google Client Secret {{ $gsc['has_client_secret'] ? '(saved — leave blank to keep)' : '' }}</label>
                <input type="password" name="client_secret" value="" placeholder="{{ $gsc['has_client_secret'] ? '••••••••' : 'Enter client secret' }}" autocomplete="new-password">
            </div>
            <div class="sa-field">
                <label>Google API Key (optional)</label>
                <input type="password" name="api_key" value="" placeholder="{{ $gsc['has_api_key'] ? '•••••••• (saved — leave blank to keep, clear field+space then empty to remove)' : 'Optional' }}" autocomplete="new-password">
                <small>Search Console Analytics uses OAuth, not API keys. This field is optional for future use.</small>
            </div>
            <div class="sa-field">
                <label>Date range (days)</label>
                <input type="number" name="date_range_days" min="1" max="90" value="{{ $gsc['date_range_days'] }}">
                <small>Latest available Search Console window (1–90). Data usually lags 2–3 days.</small>
            </div>
        </div>
    </div>

    <div class="sa-card">
        <div class="sa-card-head"><h3>Search Console Property</h3></div>
        <div class="sa-field">
            <label>Property URL</label>
            <input type="text" name="property" value="{{ $gsc['property'] }}" placeholder="https://example.com/ or sc-domain:example.com">
            <small>Must match a property the connected Google account can access in Search Console.</small>
        </div>
        <div class="sa-field" style="margin-top:12px;">
            <label>OAuth Redirect URI (copy into Google Cloud Console)</label>
            <input type="text" readonly value="{{ $gsc['redirect_uri'] }}" onclick="this.select()" style="background:#f6f6f7;cursor:copy;">
            <small>Scope required: <code>{{ $gsc['scope'] }}</code></small>
        </div>
    </div>

    <button class="sa-btn sa-btn-primary" type="submit">Save settings</button>
</form>

<div class="sa-card" style="margin-top:16px;">
    <div class="sa-card-head"><h3>How to get these credentials</h3></div>
    <ol class="imp-howto" style="margin:0;">
        <li>Go to <a href="https://console.cloud.google.com/" target="_blank" rel="noopener">Google Cloud Console</a>.</li>
        <li>Create a Google Cloud Project or select an existing project.</li>
        <li>Open <strong>APIs &amp; Services → Library</strong>.</li>
        <li>Enable the <strong>Google Search Console API</strong>.</li>
        <li>Open <strong>APIs &amp; Services → Credentials</strong>.</li>
        <li>Create <strong>OAuth 2.0 Client ID</strong>.</li>
        <li>Select application type <strong>Web application</strong>.</li>
        <li>Under Authorized redirect URIs, add the exact URI shown above on this page (do not invent one).</li>
        <li>Copy the Client ID and Client Secret into the fields above and click <strong>Save settings</strong>.</li>
        <li>Click <strong>Connect Google Search Console</strong> and authorize the Google account that owns (or can access) the Search Console property.</li>
        <li>Enter the Property URL (URL-prefix or <code>sc-domain:</code>) and click <strong>Test Connection</strong>.</li>
    </ol>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('gsc-test-btn')?.addEventListener('click', function () {
    var btn = this;
    var out = document.getElementById('gsc-test-result');
    btn.disabled = true;
    out.textContent = 'Testing connection…';
    fetch('{{ route('superadmin.gsc.test') }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: '{}'
    }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) {
          out.textContent = res.j.message || (res.ok ? 'OK' : 'Failed');
          out.style.color = res.ok ? '#0c5132' : '#8e1f0b';
      })
      .catch(function () {
          out.textContent = 'Could not reach the server.';
          out.style.color = '#8e1f0b';
      })
      .finally(function () { btn.disabled = false; });
});
</script>
@endpush
