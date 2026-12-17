@extends('admins.master')
@php
use App\Models\Admins\Gallerie;
$edit = $edit ?? new \App\Models\Admins\Product();
$isEdit = !empty($edit->id);
$hasOld = session()->hasOldInput();
$val = function ($key, $default = '') use ($edit) {
    return old($key, data_get($edit, $key, $default));
};
$selectedBrandId = $hasOld ? old('brand') : ($edit->getAttributes()['brand'] ?? null);
$selectedCategoryId = $hasOld ? old('category_id') : ($edit->category_id ?? null);
$selectedSubCategoryId = $hasOld ? old('subcategory_id') : ($edit->subcategory_id ?? null);
$gscReady = false;
try {
    $gscReady = app(\App\Services\Google\GoogleSearchConsoleSettings::class)->isConnected();
} catch (\Throwable $e) {
    $gscReady = false;
}
$files = collect();
if ($isEdit) { $files = Gallerie::where('product_id', $edit->id)->get(); }
$cats = [];
if ($selectedCategoryId !== null && $selectedCategoryId !== '') {
    $cats = is_array($selectedCategoryId) ? $selectedCategoryId : explode(',', (string) $selectedCategoryId);
}
$seoFirst = collect($seo ?? [])->first();
$seoTitle = old('stitle', $seoFirst->title ?? '');
$seoDesc = old('sdescription', $seoFirst->description ?? '');
$seoKeys = old('skeywords', $seoFirst->keywords ?? '');
@endphp

@section('title', $isEdit ? 'Edit product' : 'Add product')
@section('page_title', $isEdit ? 'Edit product' : 'Add product')
@section('page_subtitle', $isEdit ? ($edit->product_name ?? 'Update catalog item') : 'Create a new catalog item for this store')

@section('product_active','active')
@section('product_active_c1','collapse in')
@section('product_child_1_active','active')

@section('page_actions')
    <button type="button" id="save-product-top" class="sa-btn sa-btn-primary" @if(!$isEdit) disabled @endif aria-disabled="{{ $isEdit ? 'false' : 'true' }}">
        <svg width="14" height="14" viewBox="0 0 16 16" fill="none" style="margin-right:4px"><path d="M13.5 2.5L6 10 2.5 6.5" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Save product
    </button>
@endsection

@push('styles')
<style>
/* ── Tab nav ── */
.pf-tabs {
    display: flex;
    gap: 0;
    border-bottom: 2px solid var(--sa-border);
    margin-bottom: 20px;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}
.pf-tab {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 18px;
    font-size: 13px;
    font-weight: 600;
    color: var(--sa-muted);
    text-decoration: none;
    border-bottom: 2px solid transparent;
    margin-bottom: -2px;
    cursor: pointer;
    white-space: nowrap;
    background: none;
    border-top: none;
    border-left: none;
    border-right: none;
    transition: color .15s, border-color .15s;
}
.pf-tab:hover { color: var(--sa-text); }
.pf-tab.is-active { color: #008060; border-bottom-color: #008060; }
.pf-tab svg { opacity: .6; }
.pf-tab.is-active svg { opacity: 1; }

.pf-pane {
    display: block !important;
    height: 0;
    overflow: hidden;
    visibility: hidden;
    position: absolute;
    left: -9999px;
    width: 1px;
}
.pf-pane.is-active {
    height: auto;
    overflow: visible;
    visibility: visible;
    position: static;
    left: auto;
    width: auto;
}

/* Summernote height */
.note-editable { min-height: 200px !important; }
.sa-field.has-error .form-control,
.form-control.is-invalid { border-color: #d72c0d !important; box-shadow: 0 0 0 1px #d72c0d; }
.sa-field-error { display:block; margin-top:6px; color:#d72c0d; font-size:12px; font-weight:600; }
.sa-alert-error { background:#fff4f4; border:1px solid #f4c7c3; color:#8e1f0b; border-radius:10px; padding:12px 14px; }
.sa-btn-primary:disabled { opacity: 0.45; cursor: not-allowed; box-shadow: none; }
.sa-media-drop.sa-media-drop-clickable { cursor: pointer; position: relative; }
.sa-media-drop.sa-media-drop-clickable:focus { outline: 2px solid #008060; outline-offset: 2px; }
.sa-featured-file-input {
    display: block;
    max-width: 260px;
    margin: 0 auto 10px;
}
label.sa-featured-file-label {
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin: 0 0 10px;
}
</style>
@endpush

@section('content')
<div class="sa-product-form">
    <a href="{{ route('admins.products') }}" class="sa-back-link">&larr; All products</a>

    @if ($errors->any())
        @php
            $tabHints = [
                'product_name' => 'Details',
                'slug' => 'Details',
                'short_discriiption' => 'Details',
                'selling_price' => 'Pricing & Inventory',
                'discount_price' => 'Pricing & Inventory',
                'product_quantity' => 'Pricing & Inventory',
                'category_id' => 'Organize',
                'brand' => 'Organize',
                'subcategory_id' => 'Organize',
                'image_one' => 'Media',
                'gallary_images' => 'Media',
                'stitle' => 'SEO tab',
                'sdescription' => 'SEO tab',
            ];
        @endphp
        <div class="sa-alert sa-alert-error" id="product-form-errors" style="margin:0 0 14px;">
            <strong>Please fix these fields:</strong>
            <ul style="margin:8px 0 0;padding-left:18px;">
                @foreach ($errors->getMessages() as $key => $messages)
                    @foreach ($messages as $error)
                        <li data-field="{{ $key }}">
                            {{ $error }}
                            @if(isset($tabHints[$key]))
                                <span class="sa-muted" style="font-weight:500;"> — open <strong>{{ $tabHints[$key] }}</strong> tab</span>
                            @endif
                        </li>
                    @endforeach
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $showRestoreHint = (bool) session('product_form_restore_hint');
    @endphp
    @if($showRestoreHint)
        <div class="sa-alert sa-alert-error" style="margin:0 0 14px;background:#fff8e6;border-color:#e6c200;color:#5c4813;">
            <strong>Your last entries were restored from this browser</strong> (the server did not receive all fields — often because images made the upload too large). Fix the errors below and try again with smaller images if needed.
        </div>
    @endif

    <form id="product_form" method="post" enctype="multipart/form-data" novalidate
          action="{{ $isEdit ? route('admins.product_form', $edit->id, false) : route('admins.product_form', [], false) }}"
          data-has-errors="{{ $errors->any() ? '1' : '0' }}"
          data-restore-hint="{{ session('product_form_restore_hint') ? '1' : '0' }}"
          data-is-edit="{{ $isEdit ? '1' : '0' }}"
          data-error-fields="{{ $errors->any() ? e(implode(',', $errors->keys())) : '' }}">
        @csrf
        <input type="hidden" name="_form_snapshot" id="product_form_snapshot" value="">
        <input type="hidden" name="sub_cat_id" value="{{ $selectedSubCategoryId ?: 0 }}">
        @if($isEdit)
            <input type="hidden" name="hidden_id" value="{{ $edit->id }}">
        @endif

        @php
            $flagFeatured = $hasOld ? (old('Featured') !== null) : ($isEdit ? ((int) ($edit->Featured ?? 0) === 1) : true);
            $flagNewArrival = $hasOld ? (old('New_Arrival') !== null) : ($isEdit ? ((int) ($edit->New_Arrival ?? 0) === 1) : true);
            $flagSale = $hasOld ? (old('Sale') !== null) : ($isEdit ? ((int) ($edit->Sale ?? 0) === 1) : false);
            $flagOriginal = $hasOld ? (old('show_original_badge') !== null) : ($isEdit ? ((int) ($edit->show_original_badge ?? 0) === 1) : false);
        @endphp

        {{-- Product Name always visible --}}
        <div class="sa-card" style="margin-bottom:14px;">
            <div class="sa-form-grid sa-form-grid-2" style="align-items:flex-end;gap:14px;">
                <div class="sa-field {{ ($errors->has('product_name') && trim((string) $val('product_name')) === '') ? 'has-error' : '' }}" style="margin:0;">
                    <label for="product_name">Product name <span style="color:#d72c0d;">*</span></label>
                    <input type="text" id="product_name" name="product_name" required class="form-control"
                           value="{{ $val('product_name') }}"
                           onkeyup="create_slug()" placeholder="e.g. Classic Cotton T-Shirt">
                    @error('product_name')
                        @if(trim((string) $val('product_name')) === '')
                            <small class="sa-field-error">{{ $message }}</small>
                        @endif
                    @enderror
                </div>
                <div class="sa-field {{ ($errors->has('slug') && trim((string) $val('slug')) === '') ? 'has-error' : '' }}" style="margin:0;">
                    <label for="slug">URL handle <span style="color:#d72c0d;">*</span></label>
                    <input type="text" id="slug" name="slug" required class="form-control"
                           value="{{ $val('slug') }}"
                           placeholder="classic-cotton-t-shirt">
                    <small>Auto-generated from name</small>
                    @error('slug')
                        @if(trim((string) $val('slug')) === '')
                            <small class="sa-field-error">{{ $message }}</small>
                        @endif
                    @enderror
                </div>
            </div>
        </div>

        {{-- Homepage visibility — always visible, not buried in tabs --}}
        <div class="sa-card" style="margin-bottom:14px;border-color:#aee9d1;background:#f6fffb;">
            <div class="sa-card-head">
                <h3>Homepage visibility</h3>
                <small>Tick these so the product appears on the storefront homepage</small>
            </div>
            <div class="sa-flag-list" style="flex-direction:row;flex-wrap:wrap;gap:10px;">
                <label class="sa-flag" style="min-width:220px;flex:1;background:#fff;">
                    <input type="checkbox" value="1" name="Featured" {{ $flagFeatured ? 'checked' : '' }}>
                    <span><strong>Show on homepage</strong><br><small style="font-weight:400;color:#6d7175;">Featured products slider</small></span>
                </label>
                <label class="sa-flag" style="min-width:220px;flex:1;background:#fff;">
                    <input type="checkbox" value="1" name="New_Arrival" {{ $flagNewArrival ? 'checked' : '' }}>
                    <span><strong>New arrival</strong><br><small style="font-weight:400;color:#6d7175;">Also used to fill homepage</small></span>
                </label>
                <label class="sa-flag" style="min-width:220px;flex:1;background:#fff;">
                    <input type="checkbox" value="1" name="Sale" {{ $flagSale ? 'checked' : '' }}>
                    <span><strong>On sale</strong><br><small style="font-weight:400;color:#6d7175;">Sale / discount sections</small></span>
                </label>
                <label class="sa-flag" style="min-width:220px;flex:1;background:#fff;">
                    <input type="checkbox" value="1" name="show_original_badge" {{ $flagOriginal ? 'checked' : '' }}>
                    <span><strong>100% Original badge</strong><br><small style="font-weight:400;color:#6d7175;">Show badge on product images</small></span>
                </label>
            </div>
        </div>

        {{-- Tab nav --}}
        <nav class="pf-tabs" id="pf-tab-nav">
            <button type="button" class="pf-tab is-active" data-tab="details">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="none"><rect x="1" y="1" width="14" height="14" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="M4 5h8M4 8h6M4 11h4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                Details
            </button>
            <button type="button" class="pf-tab" data-tab="media">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="none"><rect x="1" y="1" width="14" height="14" rx="2" stroke="currentColor" stroke-width="1.5"/><circle cx="5.5" cy="5.5" r="1.5" stroke="currentColor" stroke-width="1.5"/><path d="M1 11l4-4 3 3 2-2 5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Media
            </button>
            <button type="button" class="pf-tab" data-tab="pricing">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.5"/><path d="M8 4v8M5.5 10.5c0 .8 1.1 1.5 2.5 1.5s2.5-.7 2.5-1.5-1.1-1.5-2.5-1.5-2.5-.7-2.5-1.5S6.9 5.5 8 5.5s2.5.7 2.5 1.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                Pricing &amp; Inventory
            </button>
            <button type="button" class="pf-tab" data-tab="organize">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="none"><path d="M2 4h12M2 8h8M2 12h10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                Organize
            </button>
            <button type="button" class="pf-tab" data-tab="howto">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="none"><rect x="3" y="2" width="10" height="12" rx="1.5" stroke="currentColor" stroke-width="1.5"/><path d="M6 6h4M6 9h3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                How to Use
            </button>
            <button type="button" class="pf-tab" data-tab="ingredients">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="none"><path d="M8 2c2 3 5 5 5 8a5 5 0 11-10 0c0-3 3-5 5-8z" stroke="currentColor" stroke-width="1.4"/></svg>
                Ingredients
            </button>
            <button type="button" class="pf-tab" data-tab="benefits">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="none"><path d="M8 1.5l1.8 3.7 4.2.6-3 3 .7 4.1L8 11.2 4.3 12.9l.7-4.1-3-3 4.2-.6L8 1.5z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg>
                Benefits
            </button>
            <button type="button" class="pf-tab" data-tab="faq">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.5"/><path d="M6.2 6.2c0-1 .9-1.8 1.8-1.8s1.8.8 1.8 1.8c0 1.2-1.8 1.1-1.8 2.4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><circle cx="8" cy="11.4" r=".7" fill="currentColor"/></svg>
                FAQ
            </button>
            <button type="button" class="pf-tab" data-tab="seo">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="none"><circle cx="7" cy="7" r="5" stroke="currentColor" stroke-width="1.5"/><path d="M11 11l3 3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                SEO
            </button>
        </nav>

        {{-- ═══ TAB 1: Details ═══ --}}
        <div class="pf-pane is-active" id="tab-details">
            <div class="row">
                <div class="col-lg-8">
                    <div class="sa-card">
                        <div class="sa-card-head"><h3>Short description</h3><small>Displayed in product cards &amp; listings</small></div>
                        <div class="sa-field" style="margin:0;">
                            <textarea class="summernote" name="short_discriiption" id="short_discriiption"></textarea>
                            <script type="application/json" id="short_discriiption_initial">@json($val('short_discriiption') ?? '')</script>
                        </div>
                    </div>
                    <div class="sa-card">
                        <div class="sa-card-head"><h3>Product details</h3><small>Shows in the Description tab. Bold, lists, and text color appear on the product page.</small></div>
                        <div class="sa-field" style="margin:0;">
                            <textarea class="summernote" name="product_details" id="product_details"></textarea>
                            <script type="application/json" id="product_details_initial">@json($val('product_details') ?? '')</script>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="sa-card">
                        <div class="sa-card-head"><h3>Tags</h3></div>
                        <div class="sa-field" style="margin-bottom:14px;">
                            <label>Product tags</label>
                            <input type="text" data-role="tagsinput" class="form-control" name="tags"
                                   value="{{ $val('tags') }}"
                                   placeholder="summer, cotton, sale">
                            <small>Press Enter to add a tag</small>
                        </div>
                        <div class="sa-field" style="margin:0;">
                            <label>Specifications</label>
                            <input type="text" data-role="tagsinput" class="form-control" name="specification"
                                   value="{{ $val('specification') }}"
                                   placeholder="100% cotton, machine wash">
                        </div>
                    </div>
                    <div class="sa-card">
                        <div class="sa-card-head"><h3>Homepage tips</h3></div>
                        <p class="sa-muted" style="margin:0;font-size:13px;line-height:1.5;">
                            Use the green <strong>Homepage visibility</strong> box above the tabs.
                            Tick <strong>Show on homepage</strong> to put this product in the Featured Products slider.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══ TAB 2: Media ═══ --}}
        <div class="pf-pane" id="tab-media">
            <input type="hidden" name="delete_gallary_images" id="delete_gallary_images" value="">
            <div class="row">
                <div class="col-lg-5">
                    <div class="sa-card" style="height:100%;">
                        <div class="sa-card-head"><h3>Featured image</h3><small>Main product thumbnail</small></div>
                        <div class="sa-media-drop sa-media-drop-clickable" id="featured-image-drop" role="button" tabindex="0" aria-label="Choose featured image"
                             style="min-height:180px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" style="color:#babfc3;margin-bottom:8px;"><rect x="3" y="3" width="18" height="18" rx="3" stroke="currentColor" stroke-width="1.5"/><circle cx="8.5" cy="8.5" r="1.5" stroke="currentColor" stroke-width="1.5"/><path d="M3 15l5-5 4 4 3-3 6 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <p class="sa-muted" style="margin:0 0 10px;font-size:12px;">Any image — no size limit. Large files auto-compress on save to help upload.</p>
                            <input type="file" onchange="readURL(this);" id="image_one"
                                   class="form-control sa-featured-file-input" name="image_one" accept="image/*">
                            <label for="image_one" class="sa-btn sa-btn-secondary sa-featured-file-label" id="featured-image-label">
                                Choose featured image
                            </label>
                            <p class="sa-muted" id="featured-image-filename" style="margin:0 0 8px;font-size:12px;display:none;"></p>
                            <div class="sa-media-preview" style="margin-top:12px;">
                                <img src="{{ isset($edit->image_one) ? img_url($edit->image_one) : '' }}" alt=""
                                     {{ isset($edit->image_one) ? '' : 'style="display:none;"' }}
                                     style="width:140px;height:140px;object-fit:cover;border-radius:10px;border:1px solid var(--sa-border);">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="sa-card">
                        <div class="sa-card-head"><h3>Gallery images</h3><small>Up to 6 — drag to reorder</small></div>
                        <input type="file" id="pro-image" name="gallary_images[]" class="form-control" multiple accept="image/*" style="margin-bottom:12px;">
                        <div class="sa-gallery-zone preview-images-zone" style="min-height:140px;">
                            @if($isEdit)
                                @foreach($files as $key => $file)
                                    @if($file !== '')
                                        <div class="preview-image preview-show-{{ $key }}">
                                            <div class="image-cancel" data-no="{{ $key }}"><a href="{{ route('admins.gallery_delete',['id'=>$file->id]) }}">×</a></div>
                                            <div class="image-zone"><img id="pro-img-{{ $key }}" src="{{ img_url($file->photo) }}" alt=""></div>
                                        </div>
                                    @endif
                                @endforeach
                            @endif
                        </div>
                        <p class="sa-muted" style="font-size:12px;margin:10px 0 0;">Click × to remove. Drag thumbnails to reorder. These images show on the product detail gallery.</p>
                    </div>
                </div>
            </div>
            <div class="row" style="margin-top:16px;">
                <div class="col-lg-6">
                    <div class="sa-card">
                        <div class="sa-card-head"><h3>Before / After</h3><small>Shown on the product page if both are set</small></div>
                        <div class="sa-form-grid sa-form-grid-2">
                            <div class="sa-field">
                                <label>Before image</label>
                                <input type="file" name="before_image" accept="image/*" class="form-control">
                                @if(!empty($edit->before_image))
                                    <img src="{{ img_url($edit->before_image) }}" alt="" style="width:90px;height:90px;object-fit:cover;margin-top:8px;border-radius:8px;">
                                @endif
                            </div>
                            <div class="sa-field">
                                <label>After image</label>
                                <input type="file" name="after_image" accept="image/*" class="form-control">
                                @if(!empty($edit->after_image))
                                    <img src="{{ img_url($edit->after_image) }}" alt="" style="width:90px;height:90px;object-fit:cover;margin-top:8px;border-radius:8px;">
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="sa-card">
                        <div class="sa-card-head"><h3>Shades / color codes</h3><small>Shown in “Choose Your Shade”</small></div>
                        <div id="shadeRows">
                            @php $productShades = $productShades ?? collect(); @endphp
                            @forelse($productShades as $i => $shade)
                                <div class="shade-row" style="display:grid;grid-template-columns:1fr 90px 1fr auto;gap:8px;margin-bottom:8px;align-items:end;">
                                    <input type="hidden" name="shades[{{ $i }}][id]" value="{{ $shade->id }}">
                                    <div class="sa-field" style="margin:0;"><label>Name</label><input type="text" name="shades[{{ $i }}][name]" class="form-control" value="{{ $shade->name }}"></div>
                                    <div class="sa-field" style="margin:0;"><label>Color</label><input type="color" name="shades[{{ $i }}][color_code]" class="form-control" value="{{ $shade->color_code ?: '#4b2818' }}"></div>
                                    <div class="sa-field" style="margin:0;"><label>Image</label><input type="file" name="shades[{{ $i }}][image]" accept="image/*" class="form-control"></div>
                                    <button type="button" class="sa-btn sa-btn-danger js-remove-shade">×</button>
                                </div>
                            @empty
                                <div class="shade-row" style="display:grid;grid-template-columns:1fr 90px 1fr auto;gap:8px;margin-bottom:8px;align-items:end;">
                                    <input type="hidden" name="shades[0][id]" value="">
                                    <div class="sa-field" style="margin:0;"><label>Name</label><input type="text" name="shades[0][name]" class="form-control" placeholder="Natural Black"></div>
                                    <div class="sa-field" style="margin:0;"><label>Color</label><input type="color" name="shades[0][color_code]" class="form-control" value="#1a120e"></div>
                                    <div class="sa-field" style="margin:0;"><label>Image</label><input type="file" name="shades[0][image]" accept="image/*" class="form-control"></div>
                                    <button type="button" class="sa-btn sa-btn-danger js-remove-shade">×</button>
                                </div>
                            @endforelse
                        </div>
                        <button type="button" class="sa-btn sa-btn-secondary" id="addShadeRow">Add shade</button>
                    </div>
                </div>
            </div>
            <div class="sa-card" style="margin-top:16px;">
                <div class="sa-card-head">
                    <h3>Product page feature boxes</h3>
                    <small>Image + text under the description on the product detail page (up to 5)</small>
                </div>
                @php
                    $pdpFeatures = is_array($edit->pdp_features ?? null) ? array_values($edit->pdp_features) : [];
                @endphp
                <div class="sa-form-grid" style="grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px;">
                    @for($fi = 0; $fi < 5; $fi++)
                        @php
                            $feat = $pdpFeatures[$fi] ?? ['title' => '', 'image' => ''];
                            $featImg = trim((string) ($feat['image'] ?? ''));
                        @endphp
                        <div class="sa-field" style="margin:0;border:1px solid var(--sa-border);border-radius:10px;padding:10px;">
                            <label>Box {{ $fi + 1 }}</label>
                            <input type="hidden" name="pdp_features[{{ $fi }}][existing]" value="{{ $featImg }}">
                            <input type="text" name="pdp_features[{{ $fi }}][title]" class="form-control" placeholder="e.g. Ammonia Free"
                                   value="{{ $feat['title'] ?? '' }}" style="margin-bottom:8px;">
                            <input type="file" name="pdp_features[{{ $fi }}][image]" accept="image/*" class="form-control">
                            @if($featImg !== '')
                                <img src="{{ img_url($featImg) }}" alt="" style="width:72px;height:72px;object-fit:cover;margin-top:8px;border-radius:8px;">
                            @endif
                            <p class="sa-muted" style="font-size:11px;margin:6px 0 0;">Leave title empty to hide this box.</p>
                        </div>
                    @endfor
                </div>
            </div>
        </div>

        {{-- ═══ TAB 3: Pricing & Inventory ═══ --}}
        <div class="pf-pane" id="tab-pricing">
            <div class="row">
                <div class="col-lg-6">
                    <div class="sa-card">
                        <div class="sa-card-head"><h3>Pricing</h3></div>
                        <div class="sa-form-grid sa-form-grid-2">
                            <div class="sa-field {{ ($errors->has('selling_price') && trim((string) $val('selling_price')) === '') ? 'has-error' : '' }}">
                                <label>Selling price <span style="color:#d72c0d;">*</span></label>
                                <div style="position:relative;">
                                    <span style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--sa-muted);font-weight:600;">$</span>
                                    <input type="number" class="form-control" name="selling_price" id="selling_price" min="0" step="0.01" required
                                           onkeyup="calper()" style="padding-left:22px;"
                                           value="{{ $val('selling_price') }}">
                                </div>
                                @error('selling_price')
                                    @if(trim((string) $val('selling_price')) === '')
                                        <small class="sa-field-error">{{ $message }}</small>
                                    @endif
                                @enderror
                            </div>
                            <div class="sa-field {{ $errors->has('discount_price') ? 'has-error' : '' }}">
                                <label>Discount / compare price</label>
                                <div style="position:relative;">
                                    <span style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--sa-muted);font-weight:600;">$</span>
                                    <input type="number" class="form-control" name="discount_price" id="discount_price" min="0" step="0.01"
                                           onkeyup="calper()" style="padding-left:22px;"
                                           value="{{ $val('discount_price') }}">
                                </div>
                                @error('discount_price')<small class="sa-field-error">{{ $message }}</small>@enderror
                            </div>
                        </div>
                        <div class="sa-field" style="margin-top:10px;">
                            <label>Calculated discount</label>
                            <div class="sa-readonly-pill">
                                <strong id="percent" style="font-size:18px;color:#008060;">0</strong>&nbsp;% off
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="sa-card">
                        <div class="sa-card-head"><h3>Inventory</h3></div>
                        <div class="sa-form-grid sa-form-grid-2">
                            <div class="sa-field {{ $errors->has('product_quantity') ? 'has-error' : '' }}">
                                <label>Quantity in stock</label>
                                <input type="number" class="form-control" name="product_quantity" min="0"
                                       value="{{ $val('product_quantity') }}">
                                @error('product_quantity')<small class="sa-field-error">{{ $message }}</small>@enderror
                            </div>
                            <div class="sa-field">
                                <label>Size / variant</label>
                                <input type="text" class="form-control" name="size"
                                       value="{{ $val('size') }}"
                                       placeholder="e.g. S, M, L, XL">
                            </div>
                            <div class="sa-field">
                                <label>Made in</label>
                                <input type="text" class="form-control" name="made_in"
                                       value="{{ $val('made_in') }}"
                                       placeholder="e.g. USA, China">
                            </div>
                            <div class="sa-field">
                                <label>Product type</label>
                                <input type="text" class="form-control" name="ptype"
                                       value="{{ $val('ptype') }}"
                                       placeholder="e.g. Apparel">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══ TAB 4: Organize ═══ --}}
        <div class="pf-pane" id="tab-organize">
            <div class="row">
                <div class="col-lg-6">
                    <div class="sa-card">
                        <div class="sa-card-head"><h3>Organization</h3><small>Categorize this product</small></div>
                        <div class="sa-field">
                            <label>Brand</label>
                            <select class="form-control" name="brand" id="product-brand">
                                <option value="">— Select brand —</option>
                                @foreach($brands as $brandOption)
                                    <option value="{{ $brandOption->id }}"
                                        {{ ($selectedBrandId !== null && $selectedBrandId !== '' && (string) $selectedBrandId === (string) $brandOption->id) ? 'selected' : '' }}>
                                        {{ $brandOption->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sa-field {{ ($errors->has('category_id') && trim((string) $val('category_id')) === '') ? 'has-error' : '' }}">
                            <label>Category <span style="color:#d72c0d;">*</span></label>
                            <select class="form-control" name="category_id" id="category_id" required>
                                <option value="">— Select category —</option>
                                @foreach($categories as $category)
                                    <option {{ in_array((string) $category->id, array_map('strval', $cats), true) ? 'selected' : '' }}
                                            value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id')
                                @if(trim((string) $val('category_id')) === '')
                                    <small class="sa-field-error">{{ $message }}</small>
                                @endif
                            @enderror
                        </div>
                        <div class="sa-field" style="margin:0;">
                            <label>Sub category</label>
                            <select class="form-control" name="subcategory_id">
                                <option value="">— Select sub category —</option>
                                @foreach($scategories as $category)
                                    <option {{ ((string) $selectedSubCategoryId === (string) $category->id) ? 'selected' : '' }}
                                            value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="sa-card">
                        <div class="sa-card-head"><h3>URL handle</h3></div>
                        <div class="sa-field" style="margin:0;">
                            <label for="slug2">Handle</label>
                            <input type="text" id="slug2" class="form-control"
                                   value="{{ $val('slug') }}"
                                   placeholder="product-url-slug" readonly
                                   title="Auto-synced from product name — edit on the title bar above">
                            <small>Auto-generated from product name. Homepage flags are in the green box above the tabs.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══ TAB: How to Use ═══ --}}
        <div class="pf-pane" id="tab-howto">
            <div class="sa-card">
                <div class="sa-card-head">
                    <h3>How to Use</h3>
                    <small>Shows on the product page How to Use tab. Bold, lists, and text color are kept.</small>
                </div>
                <div class="sa-field" style="margin:0;">
                    <textarea class="summernote" name="add_info" id="add_info"></textarea>
                    <script type="application/json" id="add_info_initial">@json($val('add_info') ?? '')</script>
                </div>
            </div>
        </div>

        {{-- ═══ TAB: Ingredients ═══ --}}
        <div class="pf-pane" id="tab-ingredients">
            <div class="sa-card">
                <div class="sa-card-head">
                    <h3>Ingredients</h3>
                    <small>Image + name + formatted text. Shown on the product page Ingredients tab.</small>
                </div>
                @php
                    $pdpIngredients = is_array($edit->pdp_ingredients ?? null) ? array_values($edit->pdp_ingredients) : [];
                @endphp
                <div id="ingredientRows">
                    @forelse($pdpIngredients as $ii => $ing)
                        @php $ingImg = trim((string) ($ing['image'] ?? '')); @endphp
                        <div class="ingredient-row" style="display:grid;grid-template-columns:90px 1fr auto;gap:10px;align-items:start;border:1px solid var(--sa-border);border-radius:10px;padding:12px;margin-bottom:10px;">
                            <div>
                                <input type="hidden" name="pdp_ingredients[{{ $ii }}][existing]" value="{{ $ingImg }}">
                                <input type="file" name="pdp_ingredients[{{ $ii }}][image]" accept="image/*" class="form-control">
                                @if($ingImg !== '')
                                    <img src="{{ img_url($ingImg) }}" alt="" style="width:64px;height:64px;object-fit:cover;margin-top:8px;border-radius:8px;">
                                @endif
                            </div>
                            <div>
                                <div class="sa-field" style="margin:0 0 8px;">
                                    <label>Name</label>
                                    <input type="text" name="pdp_ingredients[{{ $ii }}][title]" class="form-control" value="{{ $ing['title'] ?? '' }}" placeholder="e.g. Argan Oil">
                                </div>
                                <div class="sa-field" style="margin:0;">
                                    <label>Text</label>
                                    <textarea class="summernote" name="pdp_ingredients[{{ $ii }}][text]" id="pdp_ing_text_{{ $ii }}"></textarea>
                                    <script type="application/json" id="pdp_ing_text_{{ $ii }}_initial">@json($ing['text'] ?? '')</script>
                                </div>
                            </div>
                            <button type="button" class="sa-btn sa-btn-danger js-remove-ingredient">×</button>
                        </div>
                    @empty
                        <div class="ingredient-row" style="display:grid;grid-template-columns:90px 1fr auto;gap:10px;align-items:start;border:1px solid var(--sa-border);border-radius:10px;padding:12px;margin-bottom:10px;">
                            <div>
                                <input type="hidden" name="pdp_ingredients[0][existing]" value="">
                                <input type="file" name="pdp_ingredients[0][image]" accept="image/*" class="form-control">
                            </div>
                            <div>
                                <div class="sa-field" style="margin:0 0 8px;">
                                    <label>Name</label>
                                    <input type="text" name="pdp_ingredients[0][title]" class="form-control" placeholder="e.g. Argan Oil">
                                </div>
                                <div class="sa-field" style="margin:0;">
                                    <label>Text</label>
                                    <textarea class="summernote" name="pdp_ingredients[0][text]" id="pdp_ing_text_0"></textarea>
                                    <script type="application/json" id="pdp_ing_text_0_initial">@json('')</script>
                                </div>
                            </div>
                            <button type="button" class="sa-btn sa-btn-danger js-remove-ingredient">×</button>
                        </div>
                    @endforelse
                </div>
                <button type="button" class="sa-btn sa-btn-secondary" id="addIngredientRow">Add ingredient</button>
            </div>
        </div>

        {{-- ═══ TAB 5: Benefits ═══ --}}
        <div class="pf-pane" id="tab-benefits">
            <div class="sa-card">
                <div class="sa-card-head">
                    <h3>Product benefits</h3>
                    <small>Image + title + formatted text. Shown on the product page Benefits tab.</small>
                </div>
                @php
                    $pdpBenefits = is_array($edit->pdp_benefits ?? null) ? array_values($edit->pdp_benefits) : [];
                @endphp
                <div id="benefitRows">
                    @forelse($pdpBenefits as $bi => $ben)
                        @php $benImg = trim((string) ($ben['image'] ?? '')); @endphp
                        <div class="benefit-row" style="display:grid;grid-template-columns:90px 1fr auto;gap:10px;align-items:start;border:1px solid var(--sa-border);border-radius:10px;padding:12px;margin-bottom:10px;">
                            <div>
                                <input type="hidden" name="pdp_benefits[{{ $bi }}][existing]" value="{{ $benImg }}">
                                <input type="file" name="pdp_benefits[{{ $bi }}][image]" accept="image/*" class="form-control">
                                @if($benImg !== '')
                                    <img src="{{ img_url($benImg) }}" alt="" style="width:64px;height:64px;object-fit:cover;margin-top:8px;border-radius:8px;">
                                @endif
                            </div>
                            <div>
                                <div class="sa-field" style="margin:0 0 8px;">
                                    <label>Title</label>
                                    <input type="text" name="pdp_benefits[{{ $bi }}][title]" class="form-control" value="{{ $ben['title'] ?? '' }}" placeholder="e.g. 100% Grey Coverage">
                                </div>
                                <div class="sa-field" style="margin:0;">
                                    <label>Text</label>
                                    <textarea class="summernote" name="pdp_benefits[{{ $bi }}][text]" id="pdp_ben_text_{{ $bi }}"></textarea>
                                    <script type="application/json" id="pdp_ben_text_{{ $bi }}_initial">@json($ben['text'] ?? '')</script>
                                </div>
                            </div>
                            <button type="button" class="sa-btn sa-btn-danger js-remove-benefit">×</button>
                        </div>
                    @empty
                        <div class="benefit-row" style="display:grid;grid-template-columns:90px 1fr auto;gap:10px;align-items:start;border:1px solid var(--sa-border);border-radius:10px;padding:12px;margin-bottom:10px;">
                            <div>
                                <input type="hidden" name="pdp_benefits[0][existing]" value="">
                                <input type="file" name="pdp_benefits[0][image]" accept="image/*" class="form-control">
                            </div>
                            <div>
                                <div class="sa-field" style="margin:0 0 8px;">
                                    <label>Title</label>
                                    <input type="text" name="pdp_benefits[0][title]" class="form-control" placeholder="e.g. 100% Grey Coverage">
                                </div>
                                <div class="sa-field" style="margin:0;">
                                    <label>Text</label>
                                    <textarea class="summernote" name="pdp_benefits[0][text]" id="pdp_ben_text_0"></textarea>
                                    <script type="application/json" id="pdp_ben_text_0_initial">@json('')</script>
                                </div>
                            </div>
                            <button type="button" class="sa-btn sa-btn-danger js-remove-benefit">×</button>
                        </div>
                    @endforelse
                </div>
                <button type="button" class="sa-btn sa-btn-secondary" id="addBenefitRow">Add benefit</button>
            </div>
        </div>

        {{-- ═══ TAB 6: FAQ ═══ --}}
        <div class="pf-pane" id="tab-faq">
            <div class="sa-card">
                <div class="sa-card-head">
                    <h3>Product FAQs</h3>
                    <small>These show only on this product’s detail page — not the store FAQ page</small>
                </div>
                @php $productFaqs = $productFaqs ?? collect(); @endphp
                <div id="faqRows">
                    @forelse($productFaqs as $qi => $qrow)
                        <div class="faq-row" style="border:1px solid var(--sa-border);border-radius:10px;padding:12px;margin-bottom:10px;">
                            <input type="hidden" name="faqs[{{ $qi }}][id]" value="{{ $qrow->id }}">
                            <div class="sa-field" style="margin:0 0 8px;">
                                <label>Question</label>
                                <input type="text" name="faqs[{{ $qi }}][question]" class="form-control" value="{{ $qrow->question ?? ($qrow->ques ?? '') }}" placeholder="e.g. Does this cover grey hair?">
                            </div>
                            <div class="sa-field" style="margin:0;">
                                <label>Answer</label>
                                <textarea name="faqs[{{ $qi }}][answer]" class="form-control" rows="3" placeholder="Short answer for this product">{{ $qrow->answer ?? ($qrow->ans ?? '') }}</textarea>
                            </div>
                            <div style="text-align:right;margin-top:8px;">
                                <button type="button" class="sa-btn sa-btn-danger js-remove-faq">Remove</button>
                            </div>
                        </div>
                    @empty
                        <div class="faq-row" style="border:1px solid var(--sa-border);border-radius:10px;padding:12px;margin-bottom:10px;">
                            <input type="hidden" name="faqs[0][id]" value="">
                            <div class="sa-field" style="margin:0 0 8px;">
                                <label>Question</label>
                                <input type="text" name="faqs[0][question]" class="form-control" placeholder="e.g. Does this cover grey hair?">
                            </div>
                            <div class="sa-field" style="margin:0;">
                                <label>Answer</label>
                                <textarea name="faqs[0][answer]" class="form-control" rows="3" placeholder="Short answer for this product"></textarea>
                            </div>
                            <div style="text-align:right;margin-top:8px;">
                                <button type="button" class="sa-btn sa-btn-danger js-remove-faq">Remove</button>
                            </div>
                        </div>
                    @endforelse
                </div>
                <button type="button" class="sa-btn sa-btn-secondary" id="addFaqRow">Add FAQ</button>
            </div>
        </div>

        {{-- ═══ TAB 6: SEO ═══ --}}
        <div class="pf-pane" id="tab-seo">
            <div class="row">
                <div class="col-lg-8">
                    <div class="sa-card">
                        <div class="sa-card-head"><h3>Search engine listing</h3><small>How this product appears on Google</small></div>

                        {{-- Live SERP Preview --}}
                        <div id="serp-preview" style="background:#f8f9fa;border:1px solid var(--sa-border);border-radius:10px;padding:14px 16px;margin-bottom:18px;">
                            <div style="font-size:11px;color:#70757a;margin-bottom:4px;">Google search preview</div>
                            <div id="serp-title" style="font-size:17px;color:#1a0dab;font-weight:400;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                {{ isset($seo[0]->title) ? $seo[0]->title : 'Product title will appear here' }}
                            </div>
                            <div style="font-size:12px;color:#006621;margin:2px 0;">
                                {{ url('/') }}/product/<span id="serp-slug">{{ isset($edit->slug) ? $edit->slug : 'product-slug' }}</span>
                            </div>
                            <div id="serp-desc" style="font-size:13px;color:#4d5156;line-height:1.5;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                                {{ isset($seo[0]->description) ? $seo[0]->description : 'Product description will appear here...' }}
                            </div>
                        </div>

                        <div class="sa-field {{ $errors->has('stitle') ? 'has-error' : '' }}">
                            <label>SEO title <span id="seo-title-count" style="float:right;font-weight:400;color:var(--sa-muted);"></span></label>
                            <input type="text" class="form-control" name="stitle" id="stitle" maxlength="70"
                                   value="{{ $seoTitle }}"
                                   placeholder="Buy Product Name | Store Name">
                            <small>Recommended: 50–60 characters</small>
                            @error('stitle')<small class="sa-field-error">{{ $message }}</small>@enderror
                        </div>
                        <div class="sa-field {{ $errors->has('sdescription') ? 'has-error' : '' }}">
                            <label>Meta description <span id="seo-desc-count" style="float:right;font-weight:400;color:var(--sa-muted);"></span></label>
                            <textarea class="form-control" name="sdescription" id="sdescription" rows="3" maxlength="160"
                                      placeholder="Brief product description for search engines...">{{ $seoDesc }}</textarea>
                            <small>Recommended: 120–160 characters</small>
                            @error('sdescription')<small class="sa-field-error">{{ $message }}</small>@enderror
                        </div>
                        <div class="sa-field" style="margin:0;">
                            <label>Keywords</label>
                            <input type="text" class="form-control" name="skeywords"
                                   value="{{ $seoKeys }}"
                                   placeholder="keyword1, keyword2, keyword3">
                            <small>Comma-separated keywords</small>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="sa-card">
                        <div class="sa-card-head"><h3>SEO tips</h3></div>
                        <ul style="font-size:13px;color:var(--sa-muted);padding-left:18px;line-height:1.8;margin:0;">
                            <li>Title: 50–60 chars for best display</li>
                            <li>Description: 120–160 chars</li>
                            <li>Include main keyword in title</li>
                            <li>Avoid keyword stuffing</li>
                            <li>Use action words like "Buy", "Shop", "Get"</li>
                        </ul>
                    </div>
                    <div class="sa-card" style="margin-top:0;">
                        <div class="sa-card-head"><h3>Character limits</h3></div>
                        <div style="font-size:13px;">
                            <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                                <span>SEO title</span>
                                <span id="seo-title-bar-count" style="color:var(--sa-muted);">0/70</span>
                            </div>
                            <div style="background:#eee;border-radius:999px;height:6px;overflow:hidden;margin-bottom:14px;">
                                <div id="seo-title-bar" style="height:100%;background:#008060;width:0%;transition:width .2s;border-radius:999px;"></div>
                            </div>
                            <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                                <span>Meta description</span>
                                <span id="seo-desc-bar-count" style="color:var(--sa-muted);">0/160</span>
                            </div>
                            <div style="background:#eee;border-radius:999px;height:6px;overflow:hidden;">
                                <div id="seo-desc-bar" style="height:100%;background:#008060;width:0%;transition:width .2s;border-radius:999px;"></div>
                            </div>
                        </div>
                    </div>

                    {{-- Google Search Console Actual CTR (server-side API; no credentials in JS) --}}
                    <div class="sa-card" style="margin-top:0;" id="gsc-ctr-card">
                        <div class="sa-card-head">
                            <h3>Google Search CTR Score</h3>
                            <button type="button" class="sa-btn sa-btn-secondary sa-btn-sm" id="gsc-ctr-refresh" {{ ($isEdit && $gscReady) ? '' : 'disabled' }} title="Refresh from Search Console">Refresh</button>
                        </div>
                        <p class="sa-muted" style="margin:0 0 12px;font-size:12px;">Actual CTR from Google Search Console (not a proprietary score).</p>
                        @if(!$gscReady)
                            <p class="sa-muted" style="margin:0;font-size:13px;">Search Console is not connected yet. Product save is not affected. Super Admin can connect it under Google Search Console.</p>
                        @elseif(!$isEdit)
                            <p class="sa-muted" style="margin:0;font-size:13px;">Save the product first to load Search Console metrics for its public URL.</p>
                        @else
                            <div id="gsc-ctr-loading" style="display:none;font-size:13px;color:var(--sa-muted);">Loading Search Console data…</div>
                            <div id="gsc-ctr-empty" style="display:none;font-size:13px;color:var(--sa-muted);"></div>
                            <div id="gsc-ctr-error" style="display:none;font-size:13px;color:#8e1f0b;"></div>
                            <div id="gsc-ctr-stats" style="display:none;">
                                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:13px;">
                                    <div style="background:#f6f6f7;border-radius:8px;padding:10px;">
                                        <div style="color:var(--sa-muted);font-size:11px;font-weight:700;text-transform:uppercase;">Actual CTR</div>
                                        <div id="gsc-ctr-value" style="font-size:20px;font-weight:700;margin-top:4px;">—</div>
                                    </div>
                                    <div style="background:#f6f6f7;border-radius:8px;padding:10px;">
                                        <div style="color:var(--sa-muted);font-size:11px;font-weight:700;text-transform:uppercase;">Avg position</div>
                                        <div id="gsc-pos-value" style="font-size:20px;font-weight:700;margin-top:4px;">—</div>
                                    </div>
                                    <div style="background:#f6f6f7;border-radius:8px;padding:10px;">
                                        <div style="color:var(--sa-muted);font-size:11px;font-weight:700;text-transform:uppercase;">Clicks</div>
                                        <div id="gsc-clicks-value" style="font-size:18px;font-weight:700;margin-top:4px;">—</div>
                                    </div>
                                    <div style="background:#f6f6f7;border-radius:8px;padding:10px;">
                                        <div style="color:var(--sa-muted);font-size:11px;font-weight:700;text-transform:uppercase;">Impressions</div>
                                        <div id="gsc-impr-value" style="font-size:18px;font-weight:700;margin-top:4px;">—</div>
                                    </div>
                                </div>
                                <div style="margin-top:10px;font-size:12px;color:var(--sa-muted);">
                                    Last updated: <span id="gsc-updated-value">—</span>
                                    <span id="gsc-range-value" style="display:block;margin-top:2px;"></span>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Save footer --}}
        <div class="sa-form-footer" style="margin-top:16px;">
            <button class="sa-btn sa-btn-primary" id="save-product-bottom" type="submit" @if(!$isEdit) disabled @endif aria-disabled="{{ $isEdit ? 'false' : 'true' }}">Save product</button>
            <a href="{{ route('admins.products') }}" class="sa-btn sa-btn-secondary">Discard</a>
            <p id="save-requirements-hint" class="sa-muted" style="margin:0;font-size:12px;max-width:280px;{{ $isEdit ? 'display:none;' : '' }}">Fill <strong>name</strong>, <strong>URL handle</strong>, <strong>selling price</strong>, and <strong>category</strong> to enable Save.</p>
            <p class="sa-muted" style="margin:0 0 0 auto;">Changes apply to this store only.</p>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
<script>
// ── Tab switching ──
var gscCtrLoaded = false;
$(document).on('click', '.pf-tab', function() {
    var tab = $(this).data('tab');
    $('.pf-tab').removeClass('is-active');
    $(this).addClass('is-active');
    $('.pf-pane').removeClass('is-active');
    $('#tab-' + tab).addClass('is-active');
    // reinit summernote on tab show (needed for proper render)
    if (tab === 'details' || tab === 'howto' || tab === 'ingredients' || tab === 'benefits') {
        setTimeout(function() {
            $('#tab-' + tab + ' .summernote').each(function() {
                if (typeof window.saBootSummernote === 'function') {
                    window.saBootSummernote($(this), 220);
                } else if (!$(this).next('.note-editor').length) {
                    $(this).summernote({ height: 220, codeviewFilter: false, codeviewIframeFilter: false });
                }
            });
        }, 50);
    }
    if (tab === 'seo') {
        if (typeof loadGscCtr === 'function') {
            loadGscCtr(false);
        }
    }
});

@if($isEdit && $gscReady)
function loadGscCtr(forceRefresh) {
    if (gscCtrLoaded && !forceRefresh) return;
    var $loading = $('#gsc-ctr-loading');
    var $empty = $('#gsc-ctr-empty');
    var $error = $('#gsc-ctr-error');
    var $stats = $('#gsc-ctr-stats');
    var $btn = $('#gsc-ctr-refresh');
    $loading.show();
    $empty.hide().text('');
    $error.hide().text('');
    $stats.hide();
    $btn.prop('disabled', true);

    var url = '{{ route('admins.seo.ctr') }}?product_id={{ (int) $edit->id }}' + (forceRefresh ? '&refresh=1' : '');
    fetch(url, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
    }).then(function (r) {
        return r.json().then(function (j) { return { status: r.status, body: j }; });
    }).then(function (res) {
        gscCtrLoaded = true;
        $loading.hide();
        $btn.prop('disabled', false);
        var body = res.body || {};
        if (!body.ok) {
            $error.text(body.message || 'Could not load Search Console data.').show();
            return;
        }
        var data = body.data || {};
        if (!data.has_data) {
            $empty.text(body.message || 'No Search Console data available for this URL yet.').show();
            return;
        }
        $('#gsc-ctr-value').text(data.ctr_percent != null ? (data.ctr_percent + '%') : '—');
        $('#gsc-pos-value').text(data.position != null ? data.position : '—');
        $('#gsc-clicks-value').text(typeof data.clicks === 'number' ? data.clicks.toLocaleString() : '—');
        $('#gsc-impr-value').text(typeof data.impressions === 'number' ? data.impressions.toLocaleString() : '—');
        $('#gsc-updated-value').text(data.fetched_at || '—');
        var range = '';
        if (data.start_date && data.end_date) {
            range = 'Range: ' + data.start_date + ' → ' + data.end_date;
            if (body.cached) range += ' (cached)';
        }
        $('#gsc-range-value').text(range);
        $stats.show();
    }).catch(function () {
        $loading.hide();
        $btn.prop('disabled', false);
        $error.text('Could not reach the server.').show();
    });
}

$('#gsc-ctr-refresh').on('click', function () {
    gscCtrLoaded = false;
    loadGscCtr(true);
});
@endif

// ── Select2 ──
$(document).ready(function() {
    $('.js-example-basic-multiple').select2();
});

// ── Featured image preview ──
function readURL(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            $(input).closest('.sa-media-drop').find('.sa-media-preview img').attr('src', e.target.result).show();
        };
        reader.readAsDataURL(input.files[0]);
        var nameEl = document.getElementById('featured-image-filename');
        if (nameEl) {
            nameEl.textContent = input.files[0].name;
            nameEl.style.display = '';
        }
        var lbl = document.getElementById('featured-image-label');
        if (lbl) {
            lbl.textContent = 'Change featured image';
        }
        if (typeof window.saOnProductImagePicked === 'function') {
            window.saOnProductImagePicked(input);
        }
    }
}

function openFeaturedImagePicker() {
    var inp = document.getElementById('image_one');
    if (!inp) {
        return;
    }
    inp.disabled = false;
    if (typeof inp.showPicker === 'function') {
        try {
            inp.showPicker();
            return;
        } catch (e) {}
    }
    inp.click();
}

$(document).on('click', '#featured-image-drop', function (e) {
    if (e.target && e.target.closest('#featured-image-label')) {
        return;
    }
    if (e.target && (e.target.id === 'image_one' || e.target.closest('#image_one'))) {
        return;
    }
    if (e.target && e.target.closest('a')) {
        return;
    }
    openFeaturedImagePicker();
});

$(document).on('keydown', '#featured-image-drop', function (e) {
    if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        openFeaturedImagePicker();
    }
});

$(document).on('click', '.pf-tab[data-tab="media"]', function () {
    var inp = document.getElementById('image_one');
    if (inp) {
        inp.disabled = false;
    }
});

// ── Sub category AJAX ──
$(function(){
    var sub_cat_id = $('input[name="sub_cat_id"]').val();
    var cat_id = $('select[name="category_id"]').val();
    getSubCats(cat_id, sub_cat_id);
    $('select[name="category_id"]').change(function(){
        getSubCats($(this).val(), 0);
    });
    function getSubCats(cat_id, sub_cat_id) {
        if (cat_id != '') {
            $.ajax({
                url: "{{ route('admins.get_subCategory_html') }}",
                headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
                type: "POST",
                data: "category_id=" + cat_id + "&sub_category_id=" + sub_cat_id,
                success: function(response) {
                    $('select[name="subcategory_id"]').html(response);
                }
            });
        }
    }
});

// ── Summernote submit handling ──
$(document).on("submit", "#product_form", function() {
    if (typeof window.saSyncSummernote === 'function') {
        window.saSyncSummernote($(document));
    }
    return true;
});

// ── Gallery upload ──
$(document).ready(function() {
    var proImage = document.getElementById('pro-image');
    if (proImage) { proImage.addEventListener('change', readImage, false); }
    $(".preview-images-zone").sortable();
    $(document).on('click', '.image-cancel', function() {
        var no = $(this).data('no');
        var image_id = $(this).attr('id');
        var del = $('#delete_gallary_images').val();
        $('#delete_gallary_images').val(del + "," + image_id);
        $(".preview-image.preview-show-" + no).remove();
    });
});

var num = 0;
function readImage() {
    if (window.File && window.FileList && window.FileReader) {
        var files = event.target.files;
        var output = $(".preview-images-zone");
        for (var i = 0; i < files.length; i++) {
            var file = files[i];
            var checkdiv = $('div.preview-image').length;
            if (num <= 5 || checkdiv <= 5) {
                var picReader = new FileReader();
                picReader.addEventListener('load', function(event) {
                    var picFile = event.target;
                    var html = '<div class="preview-image preview-show-' + num + '">' +
                        '<div class="image-cancel" data-no="' + num + '">×</div>' +
                        '<div class="image-zone"><img src="' + picFile.result + '" alt=""></div>' +
                        '</div>';
                    output.append(html);
                    num++;
                });
                picReader.readAsDataURL(file);
            }
        }
    }
}

// ── Slug generator ──
var slug = function(str) {
    str = str.replace(/^\s+|\s+$/g, '').toLowerCase();
    var from = "ãàáäâẽèéëêìíïîõòóöôùúüûñç·/_,:;";
    var to   = "aaaaaeeeeeiiiiooooouuuunc------";
    for (var i = 0, l = from.length; i < l; i++) {
        str = str.replace(new RegExp(from.charAt(i), 'g'), to.charAt(i));
    }
    return str.replace(/[^a-z0-9 -]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-');
};
function create_slug() {
    var s = slug($('#product_name').val());
    $('#slug').val(s);
    $('#slug2').val(s);
    $('#serp-slug').text(s || 'product-slug');
    if (typeof window.saUpdateProductSaveState === 'function') {
        window.saUpdateProductSaveState();
    }
}

// ── Discount calc ──
function calper() {
    var sp = parseFloat($('input[name="selling_price"]').val()) || 0;
    var dp = parseFloat($('input[name="discount_price"]').val()) || 0;
    var pct = sp ? Math.ceil(((sp - dp) / sp) * 100) : 0;
    $('#percent').text(pct);
}

// ── SEO autofill + live preview + char counter ──
(function() {
    var seoTitleTouched = false, seoDescTouched = false;
    var $stitle = $('#stitle');
    var $sdesc  = $('#sdescription');
    var $skeys  = $('input[name="skeywords"]');
    var $name   = $('#product_name');
    var $tags   = $('input[name="tags"]');

    function updateBars() {
        var tLen = $stitle.val().length;
        var dLen = $sdesc.val().length;

        $('#seo-title-count').text(tLen + '/70');
        $('#seo-title-bar-count').text(tLen + '/70');
        var tPct = Math.min(tLen / 70 * 100, 100);
        $('#seo-title-bar').css({
            width: tPct + '%',
            background: tLen > 60 ? '#d72c0d' : '#008060'
        });

        $('#seo-desc-count').text(dLen + '/160');
        $('#seo-desc-bar-count').text(dLen + '/160');
        var dPct = Math.min(dLen / 160 * 100, 100);
        $('#seo-desc-bar').css({
            width: dPct + '%',
            background: dLen > 155 ? '#d72c0d' : '#008060'
        });

        $('#serp-title').text($stitle.val() || 'Product title will appear here');
        $('#serp-desc').text($sdesc.val() || 'Product description will appear here...');
    }

    $stitle.on('input', function() { seoTitleTouched = true; updateBars(); });
    $sdesc.on('input', function() { seoDescTouched = true; updateBars(); });

    function syncSeoTitle() {
        if (seoTitleTouched && $.trim($stitle.val()) !== '') return;
        var name = $.trim($name.val() || '');
        if (name) { $stitle.val('Buy ' + name + ' | {{ env("WEB_NAME", "Store") }}'); updateBars(); }
    }
    function syncSeoDesc() {
        if (seoDescTouched && $.trim($sdesc.val()) !== '') return;
        var shortHtml = '';
        if ($('#short_discriiption').length && typeof $('#short_discriiption').summernote === 'function') {
            shortHtml = $('#short_discriiption').summernote('code') || '';
        }
        var text = $('<div>').html(shortHtml).text().replace(/\s+/g, ' ').trim() || $.trim($name.val() || '');
        if (text.length > 160) text = text.substring(0, 157) + '...';
        $sdesc.val(text); updateBars();
    }
    function syncSeoKeywords() {
        if ($.trim($skeys.val()) !== '') return;
        var tags = $.trim($tags.val() || '');
        if (tags) $skeys.val(tags.replace(/-/g, ' '));
    }

    $name.on('keyup change blur', function() { create_slug(); syncSeoTitle(); syncSeoDesc(); if (window.saUpdateProductSaveState) window.saUpdateProductSaveState(); });
    $('input[name="selling_price"], input[name="discount_price"], #category_id').on('input change', function () {
        if (window.saUpdateProductSaveState) window.saUpdateProductSaveState();
    });
    $(document).on('summernote.change', '#short_discriiption', syncSeoDesc);
    $tags.on('change blur', syncSeoKeywords);

    // initial values
    if ($.trim($stitle.val()) === '') syncSeoTitle();
    if ($.trim($sdesc.val()) === '') syncSeoDesc();
    if ($.trim($skeys.val()) === '') syncSeoKeywords();
    calper();
    updateBars();

    $('#addShadeRow').on('click', function () {
        var wrap = document.getElementById('shadeRows');
        var i = wrap.querySelectorAll('.shade-row').length;
        var row = document.createElement('div');
        row.className = 'shade-row';
        row.style.cssText = 'display:grid;grid-template-columns:1fr 90px 1fr auto;gap:8px;margin-bottom:8px;align-items:end;';
        row.innerHTML = '<input type="hidden" name="shades['+i+'][id]" value="">' +
            '<div class="sa-field" style="margin:0;"><label>Name</label><input type="text" name="shades['+i+'][name]" class="form-control" placeholder="Shade name"></div>' +
            '<div class="sa-field" style="margin:0;"><label>Color</label><input type="color" name="shades['+i+'][color_code]" class="form-control" value="#4b2818"></div>' +
            '<div class="sa-field" style="margin:0;"><label>Image</label><input type="file" name="shades['+i+'][image]" accept="image/*" class="form-control"></div>' +
            '<button type="button" class="sa-btn sa-btn-danger js-remove-shade">×</button>';
        wrap.appendChild(row);
    });
    $(document).on('click', '.js-remove-shade', function () {
        $(this).closest('.shade-row').remove();
    });

    $('#addFaqRow').on('click', function () {
        var wrap = document.getElementById('faqRows');
        var i = wrap.querySelectorAll('.faq-row').length;
        var row = document.createElement('div');
        row.className = 'faq-row';
        row.style.cssText = 'border:1px solid var(--sa-border);border-radius:10px;padding:12px;margin-bottom:10px;';
        row.innerHTML = '<input type="hidden" name="faqs['+i+'][id]" value="">' +
            '<div class="sa-field" style="margin:0 0 8px;"><label>Question</label>' +
            '<input type="text" name="faqs['+i+'][question]" class="form-control" placeholder="e.g. Does this cover grey hair?"></div>' +
            '<div class="sa-field" style="margin:0;"><label>Answer</label>' +
            '<textarea name="faqs['+i+'][answer]" class="form-control" rows="3" placeholder="Short answer for this product"></textarea></div>' +
            '<div style="text-align:right;margin-top:8px;"><button type="button" class="sa-btn sa-btn-danger js-remove-faq">Remove</button></div>';
        wrap.appendChild(row);
    });
    $('#addBenefitRow').on('click', function () {
        var wrap = document.getElementById('benefitRows');
        var i = wrap.querySelectorAll('.benefit-row').length;
        var row = document.createElement('div');
        row.className = 'benefit-row';
        row.style.cssText = 'display:grid;grid-template-columns:90px 1fr auto;gap:10px;align-items:start;border:1px solid var(--sa-border);border-radius:10px;padding:12px;margin-bottom:10px;';
        row.innerHTML = '<div><input type="hidden" name="pdp_benefits['+i+'][existing]" value="">' +
            '<input type="file" name="pdp_benefits['+i+'][image]" accept="image/*" class="form-control"></div>' +
            '<div><div class="sa-field" style="margin:0 0 8px;"><label>Title</label>' +
            '<input type="text" name="pdp_benefits['+i+'][title]" class="form-control" placeholder="e.g. 100% Grey Coverage"></div>' +
            '<div class="sa-field" style="margin:0;"><label>Text</label>' +
            '<textarea class="summernote" name="pdp_benefits['+i+'][text]" id="pdp_ben_text_'+i+'"></textarea></div></div>' +
            '<button type="button" class="sa-btn sa-btn-danger js-remove-benefit">×</button>';
        wrap.appendChild(row);
        if (typeof window.saBootSummernote === 'function') {
            window.saBootSummernote($(row).find('textarea.summernote'), 160);
        }
    });
    $('#addIngredientRow').on('click', function () {
        var wrap = document.getElementById('ingredientRows');
        var i = wrap.querySelectorAll('.ingredient-row').length;
        var row = document.createElement('div');
        row.className = 'ingredient-row';
        row.style.cssText = 'display:grid;grid-template-columns:90px 1fr auto;gap:10px;align-items:start;border:1px solid var(--sa-border);border-radius:10px;padding:12px;margin-bottom:10px;';
        row.innerHTML = '<div><input type="hidden" name="pdp_ingredients['+i+'][existing]" value="">' +
            '<input type="file" name="pdp_ingredients['+i+'][image]" accept="image/*" class="form-control"></div>' +
            '<div><div class="sa-field" style="margin:0 0 8px;"><label>Name</label>' +
            '<input type="text" name="pdp_ingredients['+i+'][title]" class="form-control" placeholder="e.g. Argan Oil"></div>' +
            '<div class="sa-field" style="margin:0;"><label>Text</label>' +
            '<textarea class="summernote" name="pdp_ingredients['+i+'][text]" id="pdp_ing_text_'+i+'"></textarea></div></div>' +
            '<button type="button" class="sa-btn sa-btn-danger js-remove-ingredient">×</button>';
        wrap.appendChild(row);
        if (typeof window.saBootSummernote === 'function') {
            window.saBootSummernote($(row).find('textarea.summernote'), 160);
        }
    });
    $(document).on('click', '.js-remove-ingredient', function () {
        var wrap = document.getElementById('ingredientRows');
        if (wrap.querySelectorAll('.ingredient-row').length <= 1) {
            var row = $(this).closest('.ingredient-row');
            row.find('textarea.summernote').each(function () {
                var $el = $(this);
                if ($el.next('.note-editor').length && typeof $el.summernote === 'function') {
                    $el.summernote('code', '');
                }
                $el.val('');
            });
            row.find('input[type="text"], input[type="file"]').val('');
            row.find('input[name$="[existing]"]').val('');
            row.find('img').remove();
            return;
        }
        $(this).closest('.ingredient-row').find('textarea.summernote').each(function () {
            var $el = $(this);
            if ($el.next('.note-editor').length && typeof $el.summernote === 'function') {
                $el.summernote('destroy');
            }
        });
        $(this).closest('.ingredient-row').remove();
    });

    $(document).on('click', '.js-remove-benefit', function () {
        var wrap = document.getElementById('benefitRows');
        if (wrap.querySelectorAll('.benefit-row').length <= 1) {
            var row = $(this).closest('.benefit-row');
            row.find('textarea.summernote').each(function () {
                var $el = $(this);
                if ($el.next('.note-editor').length && typeof $el.summernote === 'function') {
                    $el.summernote('code', '');
                }
                $el.val('');
            });
            row.find('input[type="text"], input[type="file"]').val('');
            row.find('input[name$="[existing]"]').val('');
            row.find('img').remove();
            return;
        }
        $(this).closest('.benefit-row').find('textarea.summernote').each(function () {
            var $el = $(this);
            if ($el.next('.note-editor').length && typeof $el.summernote === 'function') {
                $el.summernote('destroy');
            }
        });
        $(this).closest('.benefit-row').remove();
    });

    $(document).on('click', '.js-remove-faq', function () {
        var wrap = document.getElementById('faqRows');
        if (wrap.querySelectorAll('.faq-row').length <= 1) {
            var row = $(this).closest('.faq-row');
            row.find('input[type="text"], textarea').val('');
            row.find('input[name$="[id]"]').val('');
            return;
        }
        $(this).closest('.faq-row').remove();
    });
})();

(function () {
    var form = document.getElementById('product_form');
    if (!form) return;

    function activateTab(tabName) {
        var btn = document.querySelector('.pf-tab[data-tab="' + tabName + '"]');
        if (btn) btn.click();
    }

    function fieldTab(el) {
        if (!el) return null;
        var pane = el.closest('.pf-pane');
        if (!pane || !pane.id) return null;
        return pane.id.replace(/^tab-/, '');
    }

    function showClientError(msg, el) {
        var box = document.getElementById('product-form-errors');
        if (!box) {
            box = document.createElement('div');
            box.id = 'product-form-errors';
            box.className = 'sa-alert sa-alert-error';
            box.style.margin = '0 0 14px';
            form.parentNode.insertBefore(box, form);
        }
        box.innerHTML = '<strong>Please fix these fields:</strong><ul style="margin:8px 0 0;padding-left:18px;"><li>' + msg + '</li></ul>';
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (el) {
            var tab = fieldTab(el);
            if (tab) activateTab(tab);
            try { el.focus(); } catch (e) {}
            el.classList.add('is-invalid');
        }
        if (window.toastr) toastr.error(msg);
    }

    var SAVE_READY_SELECTOR = '#product_name, #slug, #selling_price, [name="discount_price"], #category_id';

    function isFormReadyForSave() {
        var name = form.querySelector('#product_name');
        var slug = form.querySelector('#slug');
        var price = form.querySelector('#selling_price');
        var discount = form.querySelector('[name="discount_price"]');
        var category = form.querySelector('#category_id');

        if (!name || !$.trim(name.value)) {
            return false;
        }
        if (!slug || !$.trim(slug.value)) {
            return false;
        }
        if (!/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test($.trim(slug.value))) {
            return false;
        }
        if (!price || price.value === '' || isNaN(parseFloat(price.value)) || parseFloat(price.value) < 0) {
            return false;
        }
        if (discount && discount.value !== '' && !isNaN(parseFloat(discount.value)) && parseFloat(discount.value) > parseFloat(price.value)) {
            return false;
        }
        if (!category || !category.value || category.value === '0') {
            return false;
        }
        return true;
    }

    function updateSaveButtonsState() {
        if (nativeSubmitting) {
            return;
        }
        var ready = isFormReadyForSave();
        var buttons = form.querySelectorAll('button[type="submit"], #save-product-top, #save-product-bottom');
        buttons.forEach(function (btn) {
            btn.disabled = !ready;
            btn.setAttribute('aria-disabled', ready ? 'false' : 'true');
            if (!ready) {
                btn.title = 'Fill product name, URL handle, selling price, and category.';
            } else {
                btn.removeAttribute('title');
            }
        });
        var hint = document.getElementById('save-requirements-hint');
        if (hint) {
            hint.style.display = ready ? 'none' : '';
        }
    }

    function validateForm() {
        var name = form.querySelector('#product_name');
        var slug = form.querySelector('#slug');
        var price = form.querySelector('[name="selling_price"]');
        var discount = form.querySelector('[name="discount_price"]');
        var category = form.querySelector('[name="category_id"]');

        if (!isFormReadyForSave()) {
            if (!name || !$.trim(name.value)) {
                showClientError('Product name is required.', name);
            } else if (!slug || !$.trim(slug.value)) {
                showClientError('URL handle (slug) is required.', slug);
            } else if (!/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test($.trim(slug.value))) {
                showClientError('URL handle must be lowercase letters, numbers and hyphens only.', slug);
            } else if (!price || price.value === '' || isNaN(parseFloat(price.value)) || parseFloat(price.value) < 0) {
                showClientError('Selling price is required and must be a number.', price);
            } else if (discount && discount.value !== '' && !isNaN(parseFloat(discount.value)) && parseFloat(discount.value) > parseFloat(price.value)) {
                showClientError('Discount / compare price cannot be higher than selling price.', discount);
            } else if (!category || !category.value) {
                showClientError('Please select a category.', category);
            }
            updateSaveButtonsState();
            return false;
        }
        return true;
    }

    var DRAFT_KEY = 'sa_product_form_draft_v1';
    var IMAGE_DRAFT_PREFIX = 'sa_product_form_images_v1_';
    var IMAGE_DRAFT_MAX_BYTES = 12000000;
    var COMPRESS_MAX_SIDE = 1600;
    var COMPRESS_QUALITY = 0.85;
    var COMPRESS_SKIP_UNDER = 350000;
    var COMPRESS_MAX_SIDE = 1600;
    var COMPRESS_QUALITY = 0.85;
    var COMPRESS_SKIP_UNDER = 350000;

    function imageDraftStorageKey() {
        var hid = form.querySelector('input[name="hidden_id"]');
        var scope = hid && hid.value ? ('e' + hid.value) : 'new';
        return IMAGE_DRAFT_PREFIX + scope;
    }

    function fileToDataUrl(file) {
        return new Promise(function (resolve) {
            try {
                var r = new FileReader();
                r.onload = function () { resolve(r.result); };
                r.onerror = function () { resolve(null); };
                r.readAsDataURL(file);
            } catch (e) {
                resolve(null);
            }
        });
    }

    function dataUrlToFile(dataUrl, name, type) {
        try {
            var parts = String(dataUrl).split(',');
            var mime = type || ((parts[0].match(/:(.*?);/) || [])[1]) || 'image/jpeg';
            var bstr = atob(parts[1] || '');
            var n = bstr.length;
            var u8 = new Uint8Array(n);
            while (n--) {
                u8[n] = bstr.charCodeAt(n);
            }
            return blobToFile(new Blob([u8], { type: mime }), name || 'image.jpg', mime);
        } catch (e) {
            return null;
        }
    }

    function imageDraftFieldKey(input) {
        if (!input) {
            return '';
        }
        if (input.id === 'image_one' || input.name === 'image_one') {
            return 'image_one';
        }
        if (input.id === 'pro-image' || input.name === 'gallary_images[]') {
            return 'gallary_images';
        }
        if (input.name === 'before_image' || input.name === 'after_image') {
            return input.name;
        }
        return input.name || input.id || '';
    }

    function saveImageDraftForInput(input, multi) {
        if (!input || !input.files || !input.files.length) {
            return Promise.resolve();
        }
        var fieldKey = imageDraftFieldKey(input);
        if (!fieldKey) {
            return Promise.resolve();
        }
        var list = Array.prototype.slice.call(input.files);
        return Promise.all(list.map(function (file) {
            return compressImageFile(file, COMPRESS_MAX_SIDE, COMPRESS_QUALITY).then(function (f) {
                if (!f || f.size > IMAGE_DRAFT_MAX_BYTES) {
                    return null;
                }
                return fileToDataUrl(f).then(function (dataUrl) {
                    if (!dataUrl) {
                        return null;
                    }
                    return { name: f.name, type: f.type, data: dataUrl };
                }).catch(function () {
                    return null;
                });
            });
        })).then(function (rows) {
            var entries = rows.filter(Boolean);
            if (!entries.length) {
                return;
            }
            try {
                var raw = sessionStorage.getItem(imageDraftStorageKey());
                var bag = raw ? JSON.parse(raw) : { at: Date.now(), files: {} };
                if (!bag.files) {
                    bag.files = {};
                }
                bag.at = Date.now();
                bag.files[fieldKey] = multi ? entries : entries[0];
                sessionStorage.setItem(imageDraftStorageKey(), JSON.stringify(bag));
            } catch (e) {}
        });
    }

    function saveAllImageDrafts() {
        var jobs = [];
        var featured = form.querySelector('#image_one');
        if (featured && featured.files && featured.files.length) {
            jobs.push(saveImageDraftForInput(featured, false));
        }
        var gallery = form.querySelector('#pro-image');
        if (gallery && gallery.files && gallery.files.length) {
            jobs.push(saveImageDraftForInput(gallery, true));
        }
        ['before_image', 'after_image'].forEach(function (name) {
            var el = form.querySelector('[name="' + name + '"]');
            if (el && el.files && el.files.length) {
                jobs.push(saveImageDraftForInput(el, false));
            }
        });
        return Promise.all(jobs).catch(function () {
            return [];
        });
    }

    function restoreImageDrafts() {
        var raw;
        try {
            raw = sessionStorage.getItem(imageDraftStorageKey());
        } catch (e) {
            return;
        }
        if (!raw) {
            return;
        }
        var bag;
        try {
            bag = JSON.parse(raw);
        } catch (e) {
            return;
        }
        if (!bag || !bag.files || Date.now() - (bag.at || 0) > 7200000) {
            clearImageDrafts();
            return;
        }
        var files = bag.files;
        if (files.image_one && (!form.querySelector('#image_one') || !form.querySelector('#image_one').files.length)) {
            var featured = form.querySelector('#image_one');
            var one = files.image_one;
            if (featured && one && one.data) {
                setInputFiles(featured, [dataUrlToFile(one.data, one.name, one.type)]);
                if (typeof window.readURL === 'function') {
                    window.readURL(featured);
                }
            }
        }
        if (files.gallary_images && Array.isArray(files.gallary_images)) {
            var gal = form.querySelector('#pro-image');
            if (gal && (!gal.files || !gal.files.length)) {
                var galFiles = files.gallary_images.map(function (item) {
                    return dataUrlToFile(item.data, item.name, item.type);
                });
                setInputFiles(gal, galFiles);
            }
        }
        ['before_image', 'after_image'].forEach(function (name) {
            if (!files[name]) {
                return;
            }
            var el = form.querySelector('[name="' + name + '"]');
            if (el && (!el.files || !el.files.length)) {
                var item = files[name];
                setInputFiles(el, [dataUrlToFile(item.data, item.name, item.type)]);
            }
        });
    }

    function clearImageDrafts() {
        try {
            sessionStorage.removeItem(imageDraftStorageKey());
        } catch (e) {}
    }

    window.saOnProductImagePicked = function (input) {
        saveImageDraftForInput(input, input && (input.id === 'pro-image' || input.multiple));
    };

    function syncSummernoteToFields() {
        if (typeof window.saSyncSummernote === 'function') {
            window.saSyncSummernote(form ? $(form) : $(document));
            return;
        }
    }

    function serializeFormForDraft() {
        syncSummernoteToFields();
        var data = {};
        var els = form.querySelectorAll('input, select, textarea');
        for (var i = 0; i < els.length; i++) {
            var el = els[i];
            if (!el.name || el.disabled || el.type === 'file') {
                continue;
            }
            if (el.name.indexOf('[') !== -1) {
                continue;
            }
            if (el.type === 'checkbox') {
                data[el.name] = el.checked ? (el.value || '1') : '';
                continue;
            }
            if (el.type === 'radio') {
                if (el.checked) {
                    data[el.name] = el.value;
                }
                continue;
            }
            data[el.name] = el.value;
        }
        return data;
    }

    function saveFormDraft() {
        try {
            sessionStorage.setItem(DRAFT_KEY, JSON.stringify({
                at: Date.now(),
                data: serializeFormForDraft()
            }));
        } catch (e) {}
    }

    function applyFormDraft() {
        var raw;
        try {
            raw = sessionStorage.getItem(DRAFT_KEY);
        } catch (e) {
            return;
        }
        if (!raw) {
            return;
        }
        var data;
        try {
            var parsed = JSON.parse(raw);
            if (parsed && parsed.data && parsed.at) {
                if (Date.now() - parsed.at > 7200000) {
                    clearFormDraft();
                    return;
                }
                data = parsed.data;
            } else {
                data = parsed;
            }
        } catch (e) {
            return;
        }
        Object.keys(data).forEach(function (name) {
            var els = form.querySelectorAll('[name="' + name.replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '"]');
            if (!els.length) {
                return;
            }
            var val = data[name];
            els.forEach(function (el) {
                if (el.type === 'checkbox') {
                    el.checked = val !== '' && val !== null && typeof val !== 'undefined';
                } else if (el.type === 'radio') {
                    el.checked = String(el.value) === String(val);
                } else if (el.tagName === 'SELECT' || el.type !== 'file') {
                    var force = form.getAttribute('data-restore-hint') === '1';
                    if (force || el.value === '' || form.getAttribute('data-has-errors') === '1') {
                        el.value = val != null ? val : '';
                        if (el.id === 'slug2') {
                            el.value = val != null ? val : '';
                        }
                        if (typeof jQuery !== 'undefined') {
                            jQuery(el).trigger('change');
                        }
                    }
                }
            });
        });
        ['short_discriiption', 'product_details', 'add_info'].forEach(function (id) {
            if (!data[id]) {
                return;
            }
            var $el = $('#' + id);
            if ($el.length && typeof $el.summernote === 'function' && $el.next('.note-editor').length) {
                $el.summernote('code', data[id]);
            } else if ($el.length) {
                $el.val(data[id]);
            }
        });
        if (typeof create_slug === 'function') {
            create_slug();
        }
        if (typeof calper === 'function') {
            calper();
        }
    }

    function clearFormDraft() {
        try {
            sessionStorage.removeItem(DRAFT_KEY);
        } catch (e) {}
    }

    var nativeSubmitting = false;

    function setInputFiles(input, files) {
        if (!input || !files || !files.length) {
            return;
        }
        try {
            var dt = new DataTransfer();
            for (var i = 0; i < files.length; i++) {
                if (files[i]) {
                    dt.items.add(files[i]);
                }
            }
            input.files = dt.files;
        } catch (e) {}
    }

    function blobToFile(blob, name, type) {
        try {
            return new File([blob], name, { type: type || blob.type || 'image/jpeg', lastModified: Date.now() });
        } catch (e) {
            try {
                blob.name = name;
                blob.lastModifiedDate = new Date();
                return blob;
            } catch (e2) {
                return blob;
            }
        }
    }

    function compressImageFile(file, maxSide, quality) {
        return new Promise(function (resolve) {
            var done = false;
            function finish(result) {
                if (done) {
                    return;
                }
                done = true;
                resolve(result || file);
            }
            setTimeout(function () {
                finish(file);
            }, 8000);
            try {
                if (!file) {
                    finish(file);
                    return;
                }
                var mime = (file.type || '').toLowerCase();
                if (mime && mime.indexOf('image/') !== 0) {
                    finish(file);
                    return;
                }
                if (mime.indexOf('heic') !== -1 || mime.indexOf('heif') !== -1) {
                    finish(file);
                    return;
                }
                var url = URL.createObjectURL(file);
                var img = new Image();
                img.onload = function () {
                    try {
                        URL.revokeObjectURL(url);
                        var w = img.naturalWidth || img.width;
                        var h = img.naturalHeight || img.height;
                        if (!w || !h) {
                            finish(file);
                            return;
                        }
                        var scale = Math.min(1, maxSide / Math.max(w, h));
                        var cw = Math.max(1, Math.round(w * scale));
                        var ch = Math.max(1, Math.round(h * scale));
                        var canvas = document.createElement('canvas');
                        canvas.width = cw;
                        canvas.height = ch;
                        var ctx = canvas.getContext('2d');
                        if (!ctx) {
                            finish(file);
                            return;
                        }
                        ctx.drawImage(img, 0, 0, cw, ch);
                        function finishBlob(blob, outType) {
                            if (!blob || blob.size >= file.size) {
                                finish(file);
                                return;
                            }
                            var base = (file.name || 'image').replace(/\.[^.]+$/, '');
                            var ext = outType === 'image/webp' ? '.webp' : '.jpg';
                            finish(blobToFile(blob, base + ext, outType));
                        }
                        if (typeof canvas.toBlob !== 'function') {
                            finish(file);
                            return;
                        }
                        canvas.toBlob(function (blobJpg) {
                            finishBlob(blobJpg, 'image/jpeg');
                        }, 'image/jpeg', quality || 0.82);
                    } catch (e) {
                        finish(file);
                    }
                };
                img.onerror = function () {
                    URL.revokeObjectURL(url);
                    finish(file);
                };
                img.src = url;
            } catch (e) {
                finish(file);
            }
        });
    }

    function compressFormImagesBeforeSubmit() {
        var tasks = [];
        var featured = form.querySelector('#image_one');
        if (featured && featured.files && featured.files[0]) {
            tasks.push(compressImageFile(featured.files[0], COMPRESS_MAX_SIDE, COMPRESS_QUALITY).then(function (f) {
                setInputFiles(featured, [f]);
            }));
        }
        var gallery = form.querySelector('#pro-image');
        if (gallery && gallery.files && gallery.files.length) {
            var galTasks = [];
            for (var gi = 0; gi < gallery.files.length; gi++) {
                galTasks.push(compressImageFile(gallery.files[gi], COMPRESS_MAX_SIDE, COMPRESS_QUALITY));
            }
            tasks.push(Promise.all(galTasks).then(function (compressed) {
                setInputFiles(gallery, compressed);
            }));
        }
        ['before_image', 'after_image'].forEach(function (name) {
            var el = form.querySelector('[name="' + name + '"]');
            if (el && el.files && el.files[0]) {
                tasks.push(compressImageFile(el.files[0], COMPRESS_MAX_SIDE, COMPRESS_QUALITY).then(function (f) {
                    setInputFiles(el, [f]);
                }));
            }
        });
        return Promise.all(tasks).catch(function () {
            return [];
        });
    }

    function fileInputMustStayEnabled(fileInput) {
        if (!fileInput || !fileInput.name) {
            return false;
        }
        if (fileInput.id === 'image_one' || fileInput.name === 'image_one') {
            return true;
        }
        if (fileInput.id === 'pro-image' || fileInput.name === 'gallary_images[]') {
            return true;
        }
        if (fileInput.name === 'before_image' || fileInput.name === 'after_image') {
            return true;
        }
        return false;
    }

    function ensureFeaturedFileInputEnabled() {
        var featured = document.getElementById('image_one');
        if (featured) {
            featured.disabled = false;
            featured.removeAttribute('disabled');
        }
        form.querySelectorAll('input[type="file"]').forEach(function (f) {
            f.disabled = false;
        });
    }
    ensureFeaturedFileInputEnabled();

    function buildLeanProductFormData() {
        syncSummernoteToFields();
        saveFormDraft();
        var fd = new FormData();
        var els = form.querySelectorAll('input, select, textarea');
        for (var i = 0; i < els.length; i++) {
            var el = els[i];
            if (!el.name || el.disabled) {
                continue;
            }
            if (el.name === '_form_snapshot') {
                continue;
            }
            if (el.type === 'submit' || el.type === 'button') {
                continue;
            }
            if (el.type === 'file') {
                if (!el.files || !el.files.length) {
                    continue;
                }
                var fn = el.name;
                for (var fi = 0; fi < el.files.length; fi++) {
                    fd.append(fn, el.files[fi]);
                }
                continue;
            }
            if (el.type === 'checkbox') {
                if (el.checked) {
                    fd.append(el.name, el.value || '1');
                }
                continue;
            }
            if (el.type === 'radio') {
                if (el.checked) {
                    fd.append(el.name, el.value);
                }
                continue;
            }
            if (el.tagName === 'SELECT' && el.multiple) {
                for (var oi = 0; oi < el.options.length; oi++) {
                    if (el.options[oi].selected) {
                        fd.append(el.name, el.options[oi].value);
                    }
                }
                continue;
            }
            fd.append(el.name, el.value);
        }
        try {
            fd.append('_form_snapshot', JSON.stringify(serializeFormForDraft()).slice(0, 120000));
        } catch (e) {}
        return fd;
    }

    function submitProductFormViaFetch() {
        var action = form.getAttribute('action') || form.action;
        var fd = buildLeanProductFormData();
        return fetch(action, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            redirect: 'manual',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) {
            var loc = res.headers.get('Location');
            if (res.status >= 300 && res.status < 400 && loc) {
                window.location.href = loc;
                return;
            }
            if (res.ok) {
                return res.text().then(function (html) {
                    document.open();
                    document.write(html);
                    document.close();
                });
            }
            throw new Error('Save failed (HTTP ' + res.status + '). Try again with fewer images.');
        });
    }

    function clearStaleServerFieldErrors() {
        ['product_name', 'slug', 'selling_price', 'category_id', 'discount_price'].forEach(function (name) {
            var el = form.querySelector('#' + name + ', [name="' + name + '"]');
            if (el && fieldSatisfied(el)) {
                clearFieldError(el);
            }
        });
        var box = document.getElementById('product-form-errors');
        if (!box) {
            return;
        }
        ['product_name', 'slug', 'selling_price', 'category_id'].forEach(function (field) {
            var el = form.querySelector('#' + field + ', [name="' + field + '"]');
            if (!el || !fieldSatisfied(el)) {
                return;
            }
            box.querySelectorAll('li[data-field="' + field + '"]').forEach(function (li) {
                li.remove();
            });
        });
        if (!box.querySelector('li')) {
            box.style.display = 'none';
        }
    }

    var heldFiles = {};
    form.addEventListener('change', function (e) {
        var el = e.target;
        if (!el || el.type !== 'file' || !el.name) {
            return;
        }
        if (el.files && el.files.length) {
            heldFiles[el.name] = Array.prototype.slice.call(el.files);
        } else {
            delete heldFiles[el.name];
        }
    });

    function collectPickedFiles() {
        var out = [];
        Object.keys(heldFiles).forEach(function (name) {
            (heldFiles[name] || []).forEach(function (file) {
                out.push({ name: name, file: file });
            });
        });
        form.querySelectorAll('input[type="file"]').forEach(function (el) {
            if (!el.name || !el.files || !el.files.length) {
                return;
            }
            if (heldFiles[el.name]) {
                return;
            }
            for (var i = 0; i < el.files.length; i++) {
                out.push({ name: el.name, file: el.files[i] });
            }
        });
        return out;
    }

    function buildUrlEncodedBody() {
        syncSummernoteToFields();
        saveFormDraft();
        var params = new URLSearchParams();
        var els = form.querySelectorAll('input, select, textarea');
        for (var i = 0; i < els.length; i++) {
            var el = els[i];
            if (!el.name || el.disabled || el.type === 'file' || el.type === 'submit' || el.type === 'button') {
                continue;
            }
            if (el.type === 'checkbox') {
                if (el.checked) {
                    params.append(el.name, el.value || '1');
                }
                continue;
            }
            if (el.type === 'radio') {
                if (el.checked) {
                    params.append(el.name, el.value);
                }
                continue;
            }
            if (el.tagName === 'SELECT' && el.multiple) {
                for (var oi = 0; oi < el.options.length; oi++) {
                    if (el.options[oi].selected) {
                        params.append(el.name, el.options[oi].value);
                    }
                }
                continue;
            }
            params.append(el.name, el.value);
        }
        try {
            params.set('_form_snapshot', JSON.stringify(serializeFormForDraft()).slice(0, 120000));
        } catch (e) {}
        params.set('_wants_json', '1');
        return params;
    }

    function goProducts(url) {
        var target = url || '/admin/products';
        if (target.indexOf('saved=') === -1) {
            target += (target.indexOf('?') === -1 ? '?' : '&') + 'saved=1';
        }
        window.location.href = target;
    }

    function submitFilesThenGo(productId, body, files, next) {
        if (!files.length || !productId) {
            goProducts(next);
            return;
        }
        var fd = new FormData();
        var token = form.querySelector('input[name="_token"]');
        if (token) {
            fd.append('_token', token.value);
        }
        fd.append('hidden_id', String(productId));
        fd.append('_wants_json', '1');
        fd.append('_images_only', '1');
        var chain = Promise.resolve();
        files.forEach(function (item) {
            chain = chain.then(function () {
                if (!item.file || !item.file.type || item.file.type.indexOf('image/') !== 0) {
                    fd.append(item.name, item.file);
                    return;
                }
                return compressImageFile(item.file, 1600, 0.82).then(function (out) {
                    fd.append(item.name, out || item.file);
                }).catch(function () {
                    fd.append(item.name, item.file);
                });
            });
        });
        var imgHeaders = {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        };
        if (token && token.value) {
            imgHeaders['X-CSRF-TOKEN'] = token.value;
        }
        chain.then(function () {
        return fetch('/admin/product_form/' + productId, {
            method: 'POST',
            credentials: 'same-origin',
            headers: imgHeaders,
            body: fd
        }).then(function () {
            goProducts(next);
        }).catch(function () {
            goProducts(next);
        });
        }).catch(function () {
            goProducts(next);
        });
    }

    function fallbackNativeSubmit() {
        form.querySelectorAll('input[type="file"]').forEach(function (f) {
            f.disabled = !(f.files && f.files.length);
        });
        var snap = document.getElementById('product_form_snapshot');
        if (snap) {
            try {
                snap.value = JSON.stringify(serializeFormForDraft()).slice(0, 120000);
            } catch (e) {}
        }
        HTMLFormElement.prototype.submit.call(form);
    }

    function buildSaveFormData(files) {
        var fd = new FormData();
        var body = buildUrlEncodedBody();
        body.forEach(function (value, key) {
            fd.append(key, value);
        });
        (files || []).forEach(function (item) {
            if (item && item.name && item.file) {
                fd.append(item.name, item.file, item.file.name || 'image.jpg');
            }
        });
        return fd;
    }

    function submitProductFormNative() {
        if (nativeSubmitting) {
            return;
        }
        if (!validateForm()) {
            return;
        }
        nativeSubmitting = true;
        var buttons = form.querySelectorAll('button[type="submit"], #save-product-top, #save-product-bottom');
        buttons.forEach(function (btn) {
            btn.disabled = true;
            if (!btn.getAttribute('data-sa-label')) {
                btn.setAttribute('data-sa-label', btn.textContent || 'Save');
            }
            btn.textContent = 'Saving…';
        });
        var action = form.getAttribute('action') || '/admin/product_form';
        var picked = collectPickedFiles();
        var token = form.querySelector('input[name="_token"]');
        var headers = {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        };
        if (token && token.value) {
            headers['X-CSRF-TOKEN'] = token.value;
        }
        var fd = buildSaveFormData(picked);
        fetch(action, {
            method: 'POST',
            credentials: 'same-origin',
            headers: headers,
            body: fd
        }).then(function (res) {
            return res.text().then(function (text) {
                return { res: res, text: text };
            });
        }).then(function (pack) {
            if (!pack) {
                fallbackNativeSubmit();
                return;
            }
            var res = pack.res;
            var text = pack.text || '';
            var data = null;
            try {
                data = JSON.parse(text);
            } catch (e) {
                data = null;
            }
            if (data && data.ok) {
                goProducts(data.redirect || '/admin/products?saved=1');
                return;
            }
            if (data && !data.ok) {
                nativeSubmitting = false;
                buttons.forEach(function (btn) {
                    btn.textContent = btn.getAttribute('data-sa-label') || 'Save product';
                });
                updateSaveButtonsState();
                if (window.toastr) {
                    toastr.error(data.msg || 'Please fill product name, URL handle, selling price, and category.');
                }
                return;
            }
            if (res.status === 419) {
                nativeSubmitting = false;
                buttons.forEach(function (btn) {
                    btn.textContent = btn.getAttribute('data-sa-label') || 'Save product';
                });
                updateSaveButtonsState();
                if (window.toastr) {
                    toastr.error('Session expired. Refresh the page and save again.');
                }
                return;
            }
            if (res.redirected && /\/admin\/products/.test(res.url || '')) {
                goProducts(res.url);
                return;
            }
            if (res.ok && /Product Saved/i.test(text)) {
                goProducts('/admin/products');
                return;
            }
            fallbackNativeSubmit();
        }).catch(function () {
            fallbackNativeSubmit();
        });
    }

    form.addEventListener('submit', function (e) {
        if (nativeSubmitting) {
            return;
        }
        e.preventDefault();
        e.stopPropagation();
        submitProductFormNative();
        return false;
    });

    var topBtn = document.getElementById('save-product-top');
    if (topBtn) {
        topBtn.addEventListener('click', function (e) {
            e.preventDefault();
            submitProductFormNative();
        });
    }

    function clearFieldError(el) {
        if (!el) return;
        el.classList.remove('is-invalid');
        var wrap = el.closest('.sa-field');
        if (wrap) {
            wrap.classList.remove('has-error');
            wrap.querySelectorAll('.sa-field-error').forEach(function (node) {
                node.remove();
            });
            } else {
            var parent = el.parentElement;
            while (parent && parent !== form) {
                parent.querySelectorAll('.sa-field-error').forEach(function (node) {
                    if (el === parent.querySelector('input,select,textarea') || parent.contains(el)) {
                        node.remove();
                    }
                });
                parent = parent.parentElement;
            }
        }
        refreshErrorBanner();
    }

    function fieldSatisfied(el) {
        if (!el || !el.name) return false;
        var v = el.value != null ? String(el.value) : '';
        var t = $.trim(v);
        if (el.name === 'product_name' || el.name === 'slug') {
            return t !== '';
        }
        if (el.name === 'selling_price') {
            return t !== '' && !isNaN(parseFloat(t)) && parseFloat(t) >= 0;
        }
        if (el.name === 'discount_price') {
            return t === '' || (!isNaN(parseFloat(t)) && parseFloat(t) >= 0);
        }
        if (el.name === 'category_id') {
            return t !== '' && t !== '0';
        }
        if (el.name === 'image_one') {
            return !!(el.files && el.files.length);
        }
        if (el.name === 'product_quantity') {
            return t === '' || (/^\d+$/.test(t) && parseInt(t, 10) >= 0);
        }
        if (el.name === 'stitle') {
            return t.length <= 70;
        }
        if (el.name === 'sdescription') {
            return t.length <= 160;
        }
        return t !== '';
    }

    function refreshErrorBanner() {
        var box = document.getElementById('product-form-errors');
        if (!box) return;
        var rules = [
            { match: 'Product name', el: '#product_name' },
            { match: 'URL handle', el: '#slug' },
            { match: 'Selling price', el: '[name="selling_price"]' },
            { match: 'select a category', el: '#category_id' },
        ];
        box.querySelectorAll('li').forEach(function (li) {
            var text = (li.textContent || '').toLowerCase();
            rules.forEach(function (rule) {
                if (text.indexOf(rule.match.toLowerCase()) === -1) return;
                var el = form.querySelector(rule.el);
                if (el && fieldSatisfied(el)) {
                    li.remove();
                }
            });
        });
        if (!box.querySelector('li')) {
            box.style.display = 'none';
        }
        var invalid = form.querySelectorAll('.sa-field.has-error, .form-control.is-invalid');
        if (!invalid.length) {
            box.style.display = 'none';
        }
    }

    function bindLiveValidationClear() {
        form.querySelectorAll('input, select, textarea').forEach(function (el) {
            if (!el.name || el.type === 'hidden' || el.type === 'submit' || el.type === 'button') {
                return;
            }
            var evt = (el.type === 'file' || el.tagName === 'SELECT') ? 'change' : 'input';
            el.addEventListener(evt, function () {
                if (fieldSatisfied(el)) {
                    clearFieldError(el);
                }
                if (el.matches(SAVE_READY_SELECTOR)) {
                    updateSaveButtonsState();
                }
            });
        });
    }
    bindLiveValidationClear();
    updateSaveButtonsState();
    form.addEventListener('input', function (e) {
        if (e.target && e.target.matches && e.target.matches(SAVE_READY_SELECTOR)) {
            updateSaveButtonsState();
        }
    });
    form.addEventListener('change', function (e) {
        if (e.target && e.target.matches && e.target.matches(SAVE_READY_SELECTOR)) {
            updateSaveButtonsState();
        }
    });

    // After server validation errors, jump to first bad field tab
    var errFields = (form.getAttribute('data-error-fields') || '').split(',').filter(Boolean);
    if (errFields.length) {
        var map = {
            product_name: null,
            slug: null,
            selling_price: 'pricing',
            discount_price: 'pricing',
            product_quantity: 'pricing',
            category_id: 'organize',
            brand: 'organize',
            subcategory_id: 'organize',
            image_one: 'media',
            stitle: 'seo',
            sdescription: 'seo',
            skeywords: 'seo',
            short_discriiption: 'details',
            product_details: 'details',
            add_info: 'howto'
        };
        var first = errFields[0];
        var tab = map[first];
        if (tab) activateTab(tab);
        var el = form.querySelector('[name="' + first + '"], #' + first);
        if (el) {
            setTimeout(function () {
                try { el.focus(); } catch (e) {}
                el.classList.add('is-invalid');
            }, 50);
        }
        var box = document.getElementById('product-form-errors');
        if (box) box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    var galleryInput = form.querySelector('#pro-image');
    if (galleryInput) {
        galleryInput.addEventListener('change', function () {
            saveImageDraftForInput(galleryInput, true);
        });
    }
    ['before_image', 'after_image'].forEach(function (name) {
        var el = form.querySelector('[name="' + name + '"]');
        if (el) {
            el.addEventListener('change', function () {
                saveImageDraftForInput(el, false);
            });
        }
    });

    if (form.getAttribute('data-restore-hint') === '1' || form.getAttribute('data-has-errors') === '1') {
        setTimeout(function () {
            if (typeof applyFormDraft === 'function') {
                applyFormDraft();
            }
            restoreImageDrafts();
            if (form.getAttribute('data-has-errors') === '1') {
                var errFields = (form.getAttribute('data-error-fields') || '').split(',').filter(Boolean);
                errFields.forEach(function (name) {
                    var el = form.querySelector('[name="' + name + '"], #' + name);
                    if (el) {
                        el.classList.add('is-invalid');
                        var wrap = el.closest('.sa-field');
                        if (wrap) {
                            wrap.classList.add('has-error');
                        }
                    }
                });
            }
            clearStaleServerFieldErrors();
            updateSaveButtonsState();
        }, 150);
    }

    window.saUpdateProductSaveState = updateSaveButtonsState;
})();
</script>
@endpush
