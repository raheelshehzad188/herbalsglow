@extends('admins.master')
@section('title', 'Settings')
@section('page_title', 'Settings')
@section('page_subtitle', 'Manage your store')
@section('setting', 'active')

@section('content')
<div class="sa-settings-wrap">
    <p class="sa-settings-intro">Choose a setting to update store details, homepage content, SEO, or theme.</p>

    <div class="sa-settings-list">
        <a class="sa-settings-item" href="{{ route('admins.setting.section', 'general') }}">
            <span class="sa-settings-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none"><path d="M4 5.5A1.5 1.5 0 015.5 4h9A1.5 1.5 0 0116 5.5v9a1.5 1.5 0 01-1.5 1.5h-9A1.5 1.5 0 014 14.5v-9z" stroke="currentColor" stroke-width="1.5"/><path d="M7 8h6M7 11h4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
            </span>
            <span class="sa-settings-copy">
                <strong>General</strong>
                <small>Store name, contact info, logos, shipping</small>
            </span>
            <svg class="sa-settings-chevron" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>

        <a class="sa-settings-item" href="{{ route('admins.setting.section', 'homepage') }}">
            <span class="sa-settings-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none"><path d="M3 9.5L10 3l7 6.5V16a1 1 0 01-1 1h-4v-4H8v4H4a1 1 0 01-1-1V9.5z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
            </span>
            <span class="sa-settings-copy">
                <strong>Home page (legacy)</strong>
                <small>Old home images, address, footer &amp; newsletter</small>
            </span>
            <svg class="sa-settings-chevron" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>

        <a class="sa-settings-item" href="{{ url('/admin/theme-settings#group-home1') }}">
            <span class="sa-settings-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none"><path d="M3 4.5h14v3H3v-3zm0 5h14v3H3v-3zm0 5h9v3H3v-3z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
            </span>
            <span class="sa-settings-copy">
                <strong>Home 1 content</strong>
                <small>Classic slider — fashion banners, section titles</small>
            </span>
            <svg class="sa-settings-chevron" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>

        <a class="sa-settings-item" href="{{ url('/admin/theme-settings#group-home2') }}">
            <span class="sa-settings-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none"><path d="M3 4h8v12H3V4zm10 0h4v5h-4V4zm0 7h4v5h-4v-5z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
            </span>
            <span class="sa-settings-copy">
                <strong>Home 2 content</strong>
                <small>Split hero, tiles, promo banner, section titles (active layout)</small>
            </span>
            <svg class="sa-settings-chevron" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>

        <a class="sa-settings-item" href="{{ url('/admin/theme-settings#group-home3') }}">
            <span class="sa-settings-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none"><rect x="3" y="4" width="14" height="12" rx="1.5" stroke="currentColor" stroke-width="1.5"/><path d="M3 8h14" stroke="currentColor" stroke-width="1.5"/></svg>
            </span>
            <span class="sa-settings-copy">
                <strong>Home 3 content</strong>
                <small>Full-width slider — hero text, dual promos, titles</small>
            </span>
            <svg class="sa-settings-chevron" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>

        <a class="sa-settings-item" href="{{ route('admins.setting.section', 'social') }}">
            <span class="sa-settings-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none"><circle cx="10" cy="10" r="7" stroke="currentColor" stroke-width="1.5"/><path d="M6.5 10h7M10 6.5v7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
            </span>
            <span class="sa-settings-copy">
                <strong>Social media</strong>
                <small>Instagram, Facebook, TikTok, YouTube links</small>
            </span>
            <svg class="sa-settings-chevron" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>

        <a class="sa-settings-item" href="{{ route('admins.setting.section', 'seo') }}">
            <span class="sa-settings-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none"><circle cx="9" cy="9" r="5.5" stroke="currentColor" stroke-width="1.5"/><path d="M13.2 13.2L17 17" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
            </span>
            <span class="sa-settings-copy">
                <strong>SEO &amp; tracking</strong>
                <small>Meta title, description, scripts</small>
            </span>
            <svg class="sa-settings-chevron" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>

        <a class="sa-settings-item" href="{{ route('admins.setting.section', 'permalinks') }}">
            <span class="sa-settings-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none"><path d="M7.5 10a3.5 3.5 0 015.2-3.05l1.4-1.4A5.5 5.5 0 105.5 12.5l1.4-1.4A3.5 3.5 0 017.5 10z" stroke="currentColor" stroke-width="1.4"/><path d="M12.5 10a3.5 3.5 0 01-5.2 3.05l-1.4 1.4A5.5 5.5 0 1014.5 7.5l-1.4 1.4A3.5 3.5 0 0112.5 10z" stroke="currentColor" stroke-width="1.4"/></svg>
            </span>
            <span class="sa-settings-copy">
                <strong>Permalink settings</strong>
                <small>Product / category / collection URL words</small>
            </span>
            <svg class="sa-settings-chevron" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>

        <a class="sa-settings-item" href="{{ route('admins.setting.section', 'theme') }}">
            <span class="sa-settings-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none"><path d="M4 4h5v5H4V4zm7 0h5v5h-5V4zM4 11h5v5H4v-5zm9.5 1a2.5 2.5 0 100 5 2.5 2.5 0 000-5z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
            </span>
            <span class="sa-settings-copy">
                <strong>Theme</strong>
                <small>Colors, active theme, homepage layout</small>
            </span>
            <svg class="sa-settings-chevron" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>

        <a class="sa-settings-item" href="{{ route('admins.theme_settings') }}">
            <span class="sa-settings-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none"><rect x="3" y="3" width="14" height="14" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="M3 7.5h14M7.5 3v4.5" stroke="currentColor" stroke-width="1.5"/></svg>
            </span>
            <span class="sa-settings-copy">
                <strong>Theme customizer (all)</strong>
                <small>Layout switch, Home 1/2/3, header, colors, products</small>
            </span>
            <svg class="sa-settings-chevron" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
    </div>
</div>
@endsection
