@extends('admins.master')
@section('title', 'Permalink settings')
@section('page_title', 'Permalink settings')
@section('page_subtitle', 'Product, category, collection & page URL structure')
@section('setting', 'active')

@section('content')
@php
    $productPrefix = \App\Support\StorefrontPermalinks::normalizeProduct($edit->product_url_prefix ?? null);
    $categoryPrefix = \App\Support\StorefrontPermalinks::normalizeCategory($edit->category_url_prefix ?? null);
    $collectionPrefix = \App\Support\StorefrontPermalinks::normalizeCollection($edit->collection_url_prefix ?? null);
    $pagePrefix = \App\Support\StorefrontPermalinks::normalizePage($edit->page_url_prefix ?? null);
@endphp
<div class="sa-settings-wrap is-form">
    <a class="sa-back-link" href="{{ route('admins.setting') }}">&larr; Settings</a>

    <form method="post" action="{{ route('admins.setting.section', 'permalinks') }}">
        @csrf
        @if(!empty($edit->id))
            <input type="hidden" name="hidden_id" value="{{ $edit->id }}">
        @endif

        <div class="sa-card">
            <div class="sa-card-head">
                <h3>URL structure</h3>
                <small>Choose how product / category / collection / page links look on the storefront</small>
            </div>

            <div class="sa-field">
                <label>Product URL</label>
                <select name="product_url_prefix">
                    <option value="product" @if($productPrefix === 'product') selected @endif>/product/{slug} — e.g. {{ url('/product/summer-dress') }}</option>
                    <option value="products" @if($productPrefix === 'products') selected @endif>/products/{slug} — e.g. {{ url('/products/summer-dress') }}</option>
                    <option value="none" @if($productPrefix === 'none') selected @endif>/{slug} only — e.g. {{ url('/summer-dress') }}</option>
                </select>
            </div>

            <div class="sa-field">
                <label>Category URL</label>
                <select name="category_url_prefix">
                    <option value="category" @if($categoryPrefix === 'category') selected @endif>/category/{slug}</option>
                    <option value="categories" @if($categoryPrefix === 'categories') selected @endif>/categories/{slug}</option>
                    <option value="none" @if($categoryPrefix === 'none') selected @endif>/{slug} only (after domain)</option>
                </select>
            </div>

            <div class="sa-field">
                <label>Collection URL</label>
                <select name="collection_url_prefix">
                    <option value="collections" @if($collectionPrefix === 'collections') selected @endif>/collections/{slug}</option>
                    <option value="collection" @if($collectionPrefix === 'collection') selected @endif>/collection/{slug}</option>
                    <option value="none" @if($collectionPrefix === 'none') selected @endif>/{slug} only (after domain)</option>
                </select>
                <small>Index page is <code>{{ url('/collections/all') }}</code> (Shopify / Zenmart style). Individual collections stay <code>/collections/{slug}</code>.</small>
            </div>

            <div class="sa-field">
                <label>Page URL</label>
                <select name="page_url_prefix">
                    <option value="pages" @if($pagePrefix === 'pages') selected @endif>/pages/{slug} — Shopify style (e.g. {{ url('/pages/about-us') }})</option>
                    <option value="page" @if($pagePrefix === 'page') selected @endif>/page/{slug} — e.g. {{ url('/page/about-us') }}</option>
                    <option value="none" @if($pagePrefix === 'none') selected @endif>/{slug} only — e.g. {{ url('/about-us') }}</option>
                </select>
                <small>Imported Shopify page handles use this structure via <code>page_url()</code>.</small>
            </div>
        </div>

        <div class="sa-card">
            <div class="sa-card-head"><h3>Live preview</h3></div>
            <ul class="imp-howto" style="margin:0;">
                <li><strong>Product:</strong> <code id="pv-product">{{ \App\Support\StorefrontPermalinks::example('product') }}</code></li>
                <li><strong>Category:</strong> <code id="pv-category">{{ \App\Support\StorefrontPermalinks::example('category') }}</code></li>
                <li><strong>Collection:</strong> <code id="pv-collection">{{ \App\Support\StorefrontPermalinks::example('collection') }}</code></li>
                <li><strong>Page:</strong> <code id="pv-page">{{ \App\Support\StorefrontPermalinks::example('page') }}</code></li>
            </ul>
            <p class="sa-muted" style="margin:12px 0 0;font-size:13px;">Old prefixed URLs still open where possible; menu links prefer the selected structure.</p>
        </div>

        <div class="sa-form-footer">
            <button type="submit" class="sa-btn sa-btn-primary">Save permalinks</button>
            <a href="{{ route('admins.setting') }}" class="sa-btn sa-btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
