@php
    $admin     = Session::get('admin');
    $store     = \App\Support\CurrentStore::get();
    $storeName = $store->name ?? 'Store';
    $storeLetter = strtoupper(substr($storeName, 0, 1));
    $adminName   = trim((string) ($admin->name ?? ''));
    $adminEmail  = $admin->email ?? 'Admin';
    $adminLabel  = $adminName !== '' ? $adminName : $adminEmail;
    $adminLetter = strtoupper(substr($adminLabel, 0, 1));
    $adminAvatar = !empty($admin->avatar) ? asset($admin->avatar) : null;
    $isSuper     = ($admin->role ?? '') === 'super_admin';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — {{ $storeName }}</title>
    <link href="{{ asset('backend_assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('backend_assets/font-awesome/css/font-awesome.css') }}" rel="stylesheet">
    <link href="{{ asset('backend_assets/css/plugins/dataTables/datatables.min.css') }}" rel="stylesheet">
    <link href="{{ asset('backend_assets/css/plugins/select2/select2.min.css') }}" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/bootstrap.tagsinput/0.8.0/bootstrap-tagsinput.css" rel="stylesheet">
  {{-- Summernote (Bootstrap 3 compatible — admin uses BS 3.3.7, not BS4) --}}
  <link href="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.18/summernote.min.css" rel="stylesheet">
  <link href="{{ asset('backend_assets/css/shopify-admin.css') }}?v={{ @filemtime(public_path('backend_assets/css/shopify-admin.css')) ?: '1' }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="sa-body admin-shopify">
<div class="sa-shell">

  {{-- ══════════ SIDEBAR ══════════ --}}
    <aside class="sa-sidebar">

    {{-- Store brand --}}
        <div class="sa-brand">
      <span class="sa-brand-mark">{{ $storeLetter }}</span>
      <div class="sa-brand-info">
                <strong>{{ $storeName }}</strong>
        <small>{{ $isSuper ? 'Super admin' : 'Store admin' }}</small>
            </div>
      <svg class="sa-brand-caret" width="14" height="14" viewBox="0 0 16 16" fill="none">
        <path d="M6 4l4 4-4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
        </div>

    {{-- Navigation --}}
        <nav class="sa-nav">

      {{-- Home --}}
      <a class="sa-nav-item @yield('dashboard_active')" href="{{ route('admins.dashboard') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><rect x="1" y="1" width="6" height="6" rx="1.5" stroke="currentColor" stroke-width="1.4"/><rect x="9" y="1" width="6" height="6" rx="1.5" stroke="currentColor" stroke-width="1.4"/><rect x="1" y="9" width="6" height="6" rx="1.5" stroke="currentColor" stroke-width="1.4"/><rect x="9" y="9" width="6" height="6" rx="1.5" stroke="currentColor" stroke-width="1.4"/></svg>
        Home
      </a>

      {{-- Orders --}}
            <div class="sa-nav-label">Orders</div>
      <a class="sa-nav-item @yield('order1')" href="{{ route('admins.orders') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M2 2h2l2 7h6l1.5-5H5.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/><circle cx="7" cy="13" r="1" fill="currentColor"/><circle cx="12" cy="13" r="1" fill="currentColor"/></svg>
        Orders
      </a>
      <a class="sa-nav-item @yield('corder')" href="{{ route('admins.complete_orders') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M13 4L6 11 3 8" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Completed
      </a>

      {{-- Catalog --}}
            <div class="sa-nav-label">Catalog</div>
      <a class="sa-nav-item @yield('product_child_2_active')" href="{{ route('admins.products') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><rect x="1.5" y="4" width="13" height="10" rx="1.5" stroke="currentColor" stroke-width="1.4"/><path d="M5 4V3a3 3 0 016 0v1" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
        Products
      </a>
      <a class="sa-nav-item @yield('product_child_1_active')" href="{{ route('admins.product_form') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="6.5" stroke="currentColor" stroke-width="1.4"/><path d="M8 5v6M5 8h6" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
        Add product
      </a>
      <a class="sa-nav-item @yield('category_child_1_active')" href="{{ route('admins.category') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M2 4h12M2 8h8M2 12h10" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
        Categories
      </a>
      <a class="sa-nav-item @yield('collection_active')" href="{{ route('admins.collection') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><rect x="2" y="3" width="5" height="5" rx="1" stroke="currentColor" stroke-width="1.4"/><rect x="9" y="3" width="5" height="5" rx="1" stroke="currentColor" stroke-width="1.4"/><rect x="2" y="10" width="12" height="3" rx="1" stroke="currentColor" stroke-width="1.4"/></svg>
        Collections
      </a>
      <a class="sa-nav-item @yield('category_child_2_active')" href="{{ route('admins.subcategory') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M4 4h8M4 8h6M4 12h7" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
        Subcategories
      </a>
      <a class="sa-nav-item @yield('brand')" href="{{ route('admins.brand') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M8 2l1.8 3.6 4 .6-2.9 2.8.7 4-3.6-1.9L4.4 13l.7-4L2.2 6.2l4-.6L8 2z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg>
        Brands
      </a>

      {{-- Online store --}}
            <div class="sa-nav-label">Online store</div>
      <a class="sa-nav-item @yield('slider')" href="{{ route('admins.slider') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><rect x="1" y="3" width="14" height="10" rx="1.5" stroke="currentColor" stroke-width="1.4"/><path d="M6 8l2-2 2 2" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Home slider
      </a>
      <a class="sa-nav-item @yield('page_2_active')" href="{{ route('admins.pages') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M3 2h7l3 3v9a1 1 0 01-1 1H3a1 1 0 01-1-1V3a1 1 0 011-1z" stroke="currentColor" stroke-width="1.4"/><path d="M10 2v3h3" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
        Pages
      </a>
      <a class="sa-nav-item @yield('menus_active')" href="{{ route('admins.menus') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M2 4h12M2 8h12M2 12h8" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
        Menus
      </a>
      <a class="sa-nav-item @yield('menus_active')" href="{{ route('admins.menus') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M2 4h12M2 8h12M2 12h8" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
        Menus
      </a>
      <a class="sa-nav-item @yield('blog_active')" href="{{ route('admins.blog') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M2 4h12M2 7h8M2 10h6M2 13h4" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
        Blog posts
      </a>
      <a class="sa-nav-item @yield('blog_category_active')" href="{{ route('admins.blog_category') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><rect x="1" y="1" width="6" height="5" rx="1" stroke="currentColor" stroke-width="1.4"/><rect x="9" y="1" width="6" height="5" rx="1" stroke="currentColor" stroke-width="1.4"/><rect x="1" y="9" width="14" height="6" rx="1" stroke="currentColor" stroke-width="1.4"/></svg>
        Blog categories
      </a>
      <a class="sa-nav-item @yield('faq')" href="{{ route('admins.faq') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="6.5" stroke="currentColor" stroke-width="1.4"/><path d="M8 11v1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M6 6a2 2 0 114 0c0 1.5-2 1.5-2 3" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
        FAQs
      </a>
      <a class="sa-nav-item @yield('testimonials')" href="{{ route('admins.testimonials') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M3 3h10v8H7l-4 3V3z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg>
        Testimonials
      </a>
      <a class="sa-nav-item @yield('clients')" href="{{ route('admins.clients') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="6" r="3" stroke="currentColor" stroke-width="1.4"/><path d="M2 13c0-3.3 2.7-6 6-6s6 2.7 6 6" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
        Clients
      </a>

      {{-- Sales --}}
            <div class="sa-nav-label">Sales channels</div>
      <a class="sa-nav-item @yield('integrations_active')" href="{{ url('/admin/integrations') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M5.5 3.5a2 2 0 100-4 2 2 0 000 4zM10.5 16a2 2 0 100-4 2 2 0 000 4z" fill="none" stroke="currentColor" stroke-width="1.4"/><path d="M5.5 1.5H10a2 2 0 012 2v9a2 2 0 002 2" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
        Apps
      </a>
      <a class="sa-nav-item @yield('payment_methods')" href="{{ route('admins.payment_methods') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><rect x="1" y="3" width="14" height="10" rx="1.5" stroke="currentColor" stroke-width="1.4"/><path d="M1 6h14" stroke="currentColor" stroke-width="1.4"/></svg>
        Payments
      </a>
      <a class="sa-nav-item @yield('review')" href="{{ route('admins.review') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M8 2l1.5 3 3.5.5-2.5 2.5.6 3.5L8 10l-3.1 1.5.6-3.5L3 5.5 6.5 5 8 2z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg>
        Reviews
      </a>
      <a class="sa-nav-item @yield('message')" href="{{ route('admins.contact') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><rect x="1" y="2" width="14" height="10" rx="1.5" stroke="currentColor" stroke-width="1.4"/><path d="M1 5l7 4.5L15 5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
        Inbox
      </a>
      <a class="sa-nav-item @yield('news_letters')" href="{{ route('admins.news_letters') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M1 2h14v10a1 1 0 01-1 1H2a1 1 0 01-1-1V2z" stroke="currentColor" stroke-width="1.4"/><path d="M1 2l7 6 7-6" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Newsletters
      </a>

      {{-- Settings --}}
            <div class="sa-nav-label">Settings</div>
      <a class="sa-nav-item @yield('setting')" href="{{ route('admins.setting') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="2.5" stroke="currentColor" stroke-width="1.4"/><path d="M8 1v1.5M8 13.5V15M15 8h-1.5M2.5 8H1M12.3 3.7l-1.1 1.1M4.8 11.2l-1.1 1.1M12.3 12.3l-1.1-1.1M4.8 4.8L3.7 3.7" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
        Settings
      </a>
      <a class="sa-nav-item @yield('import_data')" href="{{ url('/admin/import-data') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M8 2v8M5 7l3 3 3-3" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/><path d="M2 11v2a1 1 0 001 1h10a1 1 0 001-1v-2" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
        Import data
      </a>
      <a class="sa-nav-item @yield('theme_settings')" href="{{ route('admins.theme_settings') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><rect x="1" y="1" width="14" height="14" rx="2" stroke="currentColor" stroke-width="1.4"/><path d="M1 5h14" stroke="currentColor" stroke-width="1.4"/><circle cx="4" cy="3" r=".8" fill="currentColor"/><circle cx="7" cy="3" r=".8" fill="currentColor"/></svg>
        Theme customizer
      </a>
      <a class="sa-nav-item @yield('media')" href="{{ route('admins.media') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="6.5" stroke="currentColor" stroke-width="1.4"/><path d="M8 1.5C5.5 4 4 6 4 8s1.5 4 4 6.5M8 1.5C10.5 4 12 6 12 8s-1.5 4-4 6.5M1.5 8h13" stroke="currentColor" stroke-width="1.4"/></svg>
        Social
      </a>
      <a class="sa-nav-item @yield('admin')" href="{{ route('admins.admin') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="6" cy="5" r="3" stroke="currentColor" stroke-width="1.4"/><path d="M1 14c0-2.8 2.2-5 5-5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/><path d="M11 9l1 1 2-2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Staff
      </a>
      <a class="sa-nav-item" href="{{ route('admins.profile') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="6" r="2.5" stroke="currentColor" stroke-width="1.4"/><path d="M3 13.5c.9-2 2.7-3 5-3s4.1 1 5 3" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
        My profile
      </a>
      @if($isSuper)
        <a class="sa-nav-item" href="{{ url('/superadmin/dashboard') }}">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M8 1L2 5v6l6 4 6-4V5L8 1z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg>
          Super Admin
        </a>
            @endif
      <a class="sa-nav-item" href="{{ url('/') }}" target="_blank">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M9 2h5v5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/><path d="M14 2L7 9" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/><path d="M7 3H3a1 1 0 00-1 1v9a1 1 0 001 1h9a1 1 0 001-1V9" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
        View store
      </a>
        </nav>

    {{-- Sidebar footer --}}
        <div class="sa-sidebar-foot">
      <a href="{{ route('admins.profile') }}" class="sa-user-avatar" title="Edit profile" style="{{ $adminAvatar ? 'background:transparent;padding:0;overflow:hidden;' : '' }}">
        @if($adminAvatar)
          <img src="{{ $adminAvatar }}" alt="{{ $adminLabel }}" style="width:100%;height:100%;object-fit:cover;display:block;border-radius:50%;">
        @else
          {{ $adminLetter }}
        @endif
      </a>
      <div class="sa-user-info">
        <a href="{{ route('admins.profile') }}" class="sa-user-name" title="Edit profile">{{ $adminLabel }}</a>
        <a href="{{ url('/admin/logout') }}" class="sa-logout">Log out</a>
      </div>
                            </div>
    </aside>

  {{-- ══════════ MAIN ══════════ --}}
    <main class="sa-main">

    {{-- Topbar --}}
        <header class="sa-topbar">
      <div class="sa-topbar-left">
        <div class="sa-topbar-titles">
                <h1>@yield('page_title', View::getSection('title') ?: 'Home')</h1>
          @hasSection('page_subtitle')
            <p class="sa-topbar-sub">@yield('page_subtitle')</p>
          @endif
        </div>
                    </div>
            <div class="sa-topbar-actions">
                @yield('page_actions')
        <a class="sa-btn sa-btn-secondary sa-btn-sm" href="{{ url('/') }}" target="_blank">
          <svg width="13" height="13" viewBox="0 0 16 16" fill="none"><path d="M9 2h5v5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M14 2L7 9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M7 3H3a1 1 0 00-1 1v9a1 1 0 001 1h9a1 1 0 001-1V9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
          View store
        </a>
            </div>
        </header>

    {{-- Flash messages --}}
        @if(Session::has('msg'))
      <div class="sa-alert sa-alert-{{ Session::get('msg_type', 'success') }}" style="margin:12px 24px 0;">
        {{ Session::get('msg') }}
      </div>
        @endif

    {{-- Page content --}}
        <div class="sa-content">
            @yield('content')
        </div>

    </main>
</div>{{-- .sa-shell --}}

{{-- Scripts --}}
<script src="{{ asset('backend_assets/js/jquery-3.1.1.min.js') }}"></script>
<script src="{{ asset('backend_assets/js/bootstrap.min.js') }}"></script>
<script src="{{ asset('backend_assets/js/plugins/dataTables/datatables.min.js') }}"></script>
<script src="{{ asset('backend_assets/js/plugins/select2/select2.full.min.js') }}"></script>
{{-- Summernote BS3 build (matches bootstrap.min.js v3.3.7) --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.18/summernote.min.js"></script>
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/bootstrap.tagsinput/0.8.0/bootstrap-tagsinput.min.js"></script>
    <script>
    $(document).ready(function () {
        if ($.fn.DataTable) {
        $('.dataTables-example').DataTable({ pageLength: 25, responsive: true, aaSorting: [] });
    }
    if ($.fn.select2)    { $('.select2').select2(); }
    if ($.fn.summernote) {
        window.saBootSummernote = function ($el, height) {
            if (!$el || !$el.length || $el.next('.note-editor').length) {
                return;
            }
            var initial = '';
            var seed = document.getElementById(($el.attr('id') || '') + '_initial');
            if (seed) {
                try {
                    var parsed = JSON.parse(seed.textContent || '""');
                    if (typeof parsed === 'string') {
                        initial = parsed;
                    }
                } catch (e) {}
            }
            if (!initial) {
                initial = $el.val() || '';
            }
            $el.summernote({
                height: height || 250,
                codeviewFilter: false,
                codeviewIframeFilter: false
            });
            if (initial) {
                $el.summernote('code', initial);
            }
        };
        window.saSyncSummernote = function ($root) {
            var $fields = ($root && $root.length) ? $root.find('textarea.summernote') : $('textarea.summernote');
            $fields.each(function () {
                var $field = $(this);
                if (typeof $field.summernote !== 'function') {
                    return;
                }
                if ($field.next('.note-editor').length) {
                    try {
                        if ($field.summernote('codeview.isActivated')) {
                            $field.summernote('codeview.deactivate');
                        }
                        $field.val($field.summernote('code'));
                    } catch (e) {}
                    return;
                }
                if (($field.val() || '').replace(/\s/g, '') !== '') {
                    return;
                }
                var seed = document.getElementById(($field.attr('id') || '') + '_initial');
                if (!seed) {
                    return;
                }
                try {
                    var parsed = JSON.parse(seed.textContent || '""');
                    if (typeof parsed === 'string') {
                        $field.val(parsed);
                    }
                } catch (e) {}
            });
        };
        $('.summernote').each(function () {
            var $el = $(this);
            if ($el.closest('.pf-pane').length && !$el.closest('.pf-pane').hasClass('is-active')) {
                return;
            }
            window.saBootSummernote($el, 250);
        });
    }

        $('.delete_record').click(function () {
        var href = $(this).data('href') || $(this).attr('href');
        swal({ title: 'Are you sure?', text: 'This action cannot be undone.', icon: 'warning', buttons: true, dangerMode: true })
            .then(function (ok) { if (ok) window.location.href = href; });
            return false;
        });

        @if(Session::has('msg'))
    showToastr("{{ addslashes(Session::get('msg')) }}", "{{ Session::get('msg_type') }}");
        @elseif(request('saved'))
    showToastr("Product Saved Successfully", "success");
        @endif
    });

function showToastr(msg, type) {
        if (!msg) return;
    var opts = { progressBar: true, timeOut: 4000 };
    if (type === 'success') toastr.success(msg, '', opts);
    else if (type === 'danger' || type === 'error') toastr.error(msg, '', opts);
    else if (type === 'info')    toastr.info(msg, '', opts);
    else if (type === 'warning') toastr.warning(msg, '', opts);
    else toastr.success(msg, '', opts);
    }
                </script>
    @stack('scripts')
</body>
</html>
