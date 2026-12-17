@php
    use App\Helpers\Cart;
    $site = $setting ?? DB::table('setting')->where('id', 1)->first();
    $homeLayout = storefront_home_layout($site);
    $headerClass = 'header';
    if ($homeLayout === 2) {
        $headerClass = 'header header-two';
    } elseif ($homeLayout === 3) {
        $headerClass = 'header header-two header-three';
    }
    $categories = $header_menu_categories ?? \App\Models\Admins\Category::where('status', 1)->orderBy('sort')->orderBy('id', 'desc')->get();
    $categories = collect($categories)->filter(function ($cat) {
        $img = (string) ($cat->image ?? '');
        return $img !== '' || (int) ($cat->show_on_home ?? 0) === 1;
    })->values();
    $cartQty = Cart::qty();
    $t4 = rtrim($assets_url ?? asset('theme4') . '/', '/') . '/assets/images';
    $logo = storefront_img($site->logo ?? '', $t4 . '/logos/logo.webp');
    $headerPages = $header_pages ?? collect();
    $topBarPages = $top_bar_pages ?? collect();
    $phone = $phone ?? ($site->phone ?? ($site->phonetwo ?? '+ 00645 4568'));
    $catFallback = $t4 . '/homepage-one/category-img/dresses.webp';
    $marqueeText = trim((string) ($site->welcome_message ?? ''));
    if ($marqueeText === '') {
        $storeName = trim((string) ($site->site_title ?? 'our store'));
        $marqueeText = 'Welcome to ' . ($storeName !== '' ? $storeName : 'our store') . ' | Free delivery on orders over Rs. 5000 all over Pakistan.';
    }
    $marqueeItems = collect(theme_setting('header.marquee_items', []))
        ->filter(function ($row) {
            if (!is_array($row)) {
                return false;
            }
            return trim((string) ($row['text'] ?? '')) !== '' || trim((string) ($row['icon'] ?? '')) !== '';
        })
        ->values()
        ->all();
    $miniCartProducts = Cart::products();
    $miniCartTotal = 0;
    foreach ($miniCartProducts as $mcp) {
        $miniCartTotal += (($mcp->discount_price ?: $mcp->selling_price) * $mcp->qty);
    }
    $accountUrl = session('user') ? url('/my_account') : url('/login');
@endphp
<header id="header" class="{{ $headerClass }}">
    @if(theme_setting('header.announcement_bar', true))
    <div class="header-top-section">
        <div class="container">
            <div class="header-top">
                <div class="header-profile">
                    @forelse($topBarPages as $page)
                        <a href="{{ page_url($page) }}"><span>{{ $page->name }}</span></a>
                    @empty
                        <a href="{{ $accountUrl }}"><span>Account</span></a>
                        <a href="{{ url('/track_order') }}"><span>Track Order</span></a>
                        <a href="{{ url('/faq') }}"><span>Support</span></a>
                    @endforelse
                </div>
                <div class="header-contact d-none d-lg-block">
                    <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}">
                        <span>Need help? Call us:</span>
                        <span class="contact-number">{{ $phone }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
    @endif

    <div class="header-sticky">
    @if(theme_setting('header.show_marquee', true))
    <div class="header-marquee" aria-hidden="true">
        <div class="header-marquee__inner">
            @if(!empty($marqueeItems))
                <div class="header-marquee__track">
                    @foreach([1, 2] as $loopCopy)
                        @foreach($marqueeItems as $item)
                            <span class="header-marquee__item">
                                @if(!empty($item['icon']))
                                    <span class="header-marquee__icon">{{ $item['icon'] }}</span>
                                @endif
                                @if(!empty($item['text']))
                                    <span class="header-marquee__text">{{ $item['text'] }}</span>
                                @endif
                            </span>
                        @endforeach
                    @endforeach
                </div>
            @else
                <p class="header-marquee__track header-marquee__track--plain">{{ $marqueeText }} &nbsp;&nbsp;•&nbsp;&nbsp; {{ $marqueeText }} &nbsp;&nbsp;•&nbsp;&nbsp;</p>
            @endif
        </div>
    </div>
    @endif

    <div class="header-center-section d-none d-lg-block">
        <div class="container">
            <div class="header-center">
                @if(theme_setting('header.show_logo', true))
                <div class="logo">
                    <a href="{{ url('/') }}">
                        <img src="{{ $logo }}" alt="{{ $site->site_title ?? 'Shopus' }}">
                    </a>
                </div>
                @endif

                <div class="header-cart-items">
                    @if(theme_setting('header.show_search', true))
                    <div class="header-search">
                        <button class="header-search-btn" type="button" onclick="typeof modalAction === 'function' && modalAction('.search')">
                            <span>
                                <svg width="22" height="22" viewBox="0 0 22 22" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M13.9708 16.4151C12.5227 17.4021 10.9758 17.9723 9.27353 18.0062C5.58462 18.0802 2.75802 16.483 1.05056 13.1945C-1.76315 7.77253 1.33485 1.37571 7.25086 0.167548C12.2281 -0.848249 17.2053 2.87895 17.7198 7.98579C17.9182 9.95558 17.5566 11.7939 16.5852 13.5061C16.4512 13.742 16.483 13.8725 16.6651 14.0553C18.2412 15.6386 19.8112 17.2272 21.3735 18.8244C22.1826 19.6513 22.2058 20.7559 21.456 21.4932C20.7697 22.1678 19.7047 22.1747 18.9764 21.4793C18.3623 20.8917 17.7774 20.2737 17.1796 19.6688C16.118 18.5929 15.0564 17.5153 13.9708 16.4151ZM2.89545 9.0364C2.91692 12.4172 5.59664 15.1164 8.91967 15.1042C12.2384 15.092 14.9138 12.3493 14.8889 8.98505C14.864 5.63213 12.1826 2.92508 8.89047 2.92857C5.58204 2.93118 2.87397 5.68958 2.89545 9.0364Z" fill="black"/></svg>
                            </span>
                        </button>
                        <div class="modal-wrapper search">
                            <div onclick="typeof modalAction === 'function' && modalAction('.search')" class="anywhere-away"></div>
                            <div class="modal-main">
                                <div class="wrapper-close-btn" onclick="typeof modalAction === 'function' && modalAction('.search')">
                                    <span>
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="red" class="w-6 h-6"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    </span>
                                </div>
                                <div class="wrapper-main">
                                    <form class="search-section" action="{{ url('/search') }}" method="get">
                                        <input type="text" name="q" placeholder="Search Products........." value="{{ request('q') }}">
                                        <div class="divider"></div>
                                        <button type="button">All Categories</button>
                                        <button type="submit" class="shop-btn">Search</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <div class="header-favourite">
                        <a href="{{ url('/my_wishlist') }}" class="cart-item">
                            <span>
                                <svg width="35" height="27" viewBox="0 0 35 27" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M11.4047 8.54989C11.6187 8.30247 11.8069 8.07783 12.0027 7.86001C15.0697 4.45162 20.3879 5.51717 22.1581 9.60443C23.4189 12.5161 22.8485 15.213 20.9965 17.6962C19.6524 19.498 17.95 20.9437 16.2722 22.4108C15.0307 23.4964 13.774 24.5642 12.5246 25.6408C11.6986 26.3523 11.1108 26.3607 10.2924 25.6397C8.05177 23.6657 5.79225 21.7125 3.59029 19.6964C2.35865 18.5686 1.33266 17.2553 0.638823 15.7086C-0.626904 12.8872 0.0324709 9.41204 2.22306 7.41034C4.84011 5.01855 8.81757 5.36918 11.1059 8.19281C11.1968 8.30475 11.2907 8.41404 11.4047 8.54989Z" fill="#6E6D79"/>
                                    <circle cx="26.7662" cy="8" r="8" fill="#AE1C9A"/>
                                    <path d="M26.846 13.1392C26.1632 13.1392 25.5534 13.0215 25.0164 12.7862C24.4828 12.5509 24.0602 12.2244 23.7487 11.8068C23.4404 11.3859 23.2747 10.8987 23.2515 10.3452H24.8126C24.8325 10.6468 24.9336 10.9086 25.1159 11.1307C25.3015 11.3494 25.5434 11.5185 25.8417 11.6378C26.14 11.7571 26.4715 11.8168 26.836 11.8168C27.2371 11.8168 27.5917 11.7472 27.9 11.608C28.2115 11.4687 28.4551 11.2749 28.6308 11.0263C28.8065 10.7744 28.8943 10.4844 28.8943 10.1562C28.8943 9.81487 28.8065 9.51491 28.6308 9.25639C28.4584 8.99455 28.2049 8.78906 27.8701 8.63991C27.5387 8.49077 27.1377 8.41619 26.667 8.41619H25.8069V7.16335H26.667C27.0448 7.16335 27.3763 7.09541 27.6613 6.95952C27.9497 6.82363 28.1751 6.63471 28.3375 6.39276C28.4999 6.14749 28.5811 5.8608 28.5811 5.53267C28.5811 5.2178 28.5098 4.94437 28.3673 4.71236C28.2281 4.47704 28.0292 4.29309 27.7707 4.16051C27.5155 4.02794 27.2139 3.96165 26.8659 3.96165C26.5344 3.96165 26.2245 4.02296 25.9362 4.1456C25.6511 4.26491 25.4191 4.43726 25.2402 4.66264C25.0612 4.88471 24.9651 5.15151 24.9518 5.46307H23.4653C23.4819 4.91288 23.6443 4.42898 23.9525 4.01136C24.2641 3.59375 24.6751 3.26728 25.1855 3.03196C25.6959 2.79664 26.2627 2.67898 26.8858 2.67898C27.5387 2.67898 28.1021 2.80658 28.5761 3.06179C29.0534 3.31368 29.4213 3.65009 29.6798 4.07102C29.9416 4.49195 30.0709 4.95265 30.0676 5.45312C30.0709 6.0232 29.9118 6.5071 29.5903 6.90483C29.2721 7.30256 28.8479 7.56937 28.3176 7.70526V7.7848C28.9937 7.88755 29.5174 8.15601 29.8886 8.5902C30.2631 9.02438 30.4487 9.56297 30.4454 10.206C30.4487 10.7661 30.293 11.2682 29.9781 11.7124C29.6665 12.1565 29.2406 12.5062 28.7004 12.7614C28.1601 13.0133 27.542 13.1392 26.846 13.1392Z" fill="#F9FFFB"/>
                                </svg>
                            </span>
                            <span class="cart-text">Wishlist</span>
                        </a>
                    </div>

                    @if(theme_setting('header.show_cart', true))
                    <div class="header-cart" id="headerCart">
                        <a href="{{ url('/cart') }}" class="cart-item">
                            <span class="header-cart-icon-wrap">
                                <svg width="35" height="28" viewBox="0 0 35 28" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                    <path d="M16.4444 21.897C14.8444 21.897 13.2441 21.8999 11.6441 21.8963C9.79233 21.892 8.65086 21.0273 8.12595 19.2489C7.04294 15.5794 5.95756 11.9107 4.87166 8.24203C4.6362 7.4468 4.37783 7.25412 3.55241 7.25175C2.7786 7.24964 2.00507 7.25754 1.23127 7.24911C0.512247 7.24148 0.0157813 6.79109 0.000242059 6.15064C-0.0160873 5.48281 0.475637 5.01689 1.23232 5.00873C2.11121 4.99952 2.99089 4.99214 3.86951 5.01268C5.36154 5.04769 6.52014 5.93215 6.96393 7.35415C7.14171 7.92378 7.34055 8.49026 7.46382 9.07201C7.54968 9.47713 7.77881 9.49661 8.10566 9.49582C11.8335 9.48897 15.5611 9.49134 19.2889 9.49134C21.0825 9.49134 22.8761 9.48108 24.6694 9.49503C26.0848 9.50608 27.0907 10.4906 27.0156 11.7778C27.0006 12.0363 26.925 12.2958 26.8473 12.5457C26.1317 14.8411 25.4124 17.1351 24.6879 19.4279C24.1851 21.0186 23.0223 21.8826 21.3504 21.8944C19.7151 21.906 18.0797 21.897 16.4444 21.897Z" fill="#6E6D79"/>
                                    <path d="M12.4012 27.5161C11.167 27.5227 10.1488 26.524 10.1345 25.2928C10.1201 24.0419 11.1528 22.9982 12.3967 23.0066C13.6209 23.0151 14.6422 24.0404 14.6436 25.2623C14.6451 26.4855 13.6261 27.5095 12.4012 27.5161Z" fill="#6E6D79"/>
                                    <path d="M22.509 25.2393C22.5193 26.4842 21.5393 27.4971 20.3064 27.5155C19.048 27.5342 18.0272 26.525 18.0277 25.2622C18.0279 24.0208 19.0214 23.0161 20.2572 23.0074C21.4877 22.9984 22.4988 24.0006 22.509 25.2393Z" fill="#6E6D79"/>
                                    <circle cx="26.9523" cy="8" r="8" fill="#AE1C9A"/>
                                </svg>
                                <span class="t4-cart-count">{{ $cartQty }}</span>
                            </span>
                            <span class="cart-text">Cart</span>
                        </a>
                        <div class="cart-submenu" id="headerCartSubmenu">
                            <div class="cart-wrapper-item" id="headerCartItems">
                                @forelse($miniCartProducts as $mcp)
                                @php $unit = $mcp->discount_price ?: $mcp->selling_price; @endphp
                                <div class="wrapper" data-id="{{ $mcp->id }}">
                                    <div class="wrapper-item">
                                        <div class="wrapper-img">
                                            <img src="{{ storefront_img($mcp->image_one ?? '', $t4 . '/homepage-one/product-img/product-img-1.webp') }}" alt="{{ $mcp->product_name }}">
                                        </div>
                                        <div class="wrapper-content">
                                            <h5 class="wrapper-title">{{ \Illuminate\Support\Str::limit($mcp->product_name, 40) }}</h5>
                                            <div class="price">
                                                <p class="new-price">{{ format_amount($unit) }} × {{ $mcp->qty }}</p>
                                            </div>
                                        </div>
                                    </div>
                                    <a href="{{ url('cart/remove/' . $mcp->id) }}" class="close-btn header-cart-remove" data-id="{{ $mcp->id }}" aria-label="Remove">
                                        <svg viewBox="0 0 10 10" fill="none" class="fill-current" xmlns="http://www.w3.org/2000/svg"><path d="M9.7 0.3C9.3 -0.1 8.7 -0.1 8.3 0.3L5 3.6L1.7 0.3C1.3 -0.1 0.7 -0.1 0.3 0.3C-0.1 0.7 -0.1 1.3 0.3 1.7L3.6 5L0.3 8.3C-0.1 8.7 -0.1 9.3 0.3 9.7C0.7 10.1 1.3 10.1 1.7 9.7L5 6.4L8.3 9.7C8.7 10.1 9.3 10.1 9.7 9.7C10.1 9.3 10.1 8.7 9.7 8.3L6.4 5L9.7 1.7C10.1 1.3 10.1 0.7 9.7 0.3Z"></path></svg>
                                    </a>
                                </div>
                                @empty
                                <div class="wrapper header-cart-empty">
                                    <div class="wrapper-content" style="padding:1.2rem;">
                                        <h5 class="wrapper-title">Your cart is empty</h5>
                                    </div>
                                </div>
                                @endforelse
                            </div>
                            <div class="cart-wrapper-section">
                                <div class="wrapper-line"></div>
                                <div class="wrapper-subtotal">
                                    <h5 class="wrapper-title">Subtotal</h5>
                                    <h5 class="wrapper-title" id="headerCartSubtotal">{{ format_amount($miniCartTotal) }}</h5>
                                </div>
                                <div class="cart-btn">
                                    <a href="{{ url('/cart') }}" class="shop-btn view-btn">View Cart</a>
                                    <a href="{{ url('/checkout') }}" class="shop-btn checkout-btn">Checkout Now</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                </div>
            </div>
        </div>
    </div>

    <nav class="mobile-menu d-block d-lg-none">
        <div class="mobile-menu-header d-flex justify-content-between align-items-center">
            <button class="btn" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasWithBothOptions" aria-controls="offcanvasWithBothOptions">
                <span>
                    <svg width="14" height="9" viewBox="0 0 14 9" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="14" height="1" fill="#1D1D1D"/><rect y="8" width="14" height="1" fill="#1D1D1D"/><rect y="4" width="10" height="1" fill="#1D1D1D"/></svg>
                </span>
            </button>
            <a href="{{ url('/') }}" class="mobile-header-logo">
                <img src="{{ $logo }}" alt="logo">
            </a>
            <a href="{{ url('/cart') }}" class="header-cart cart-item">
                <span class="header-cart-icon-wrap">
                    <svg width="35" height="28" viewBox="0 0 35 28" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M16.4444 21.897C14.8444 21.897 13.2441 21.8999 11.6441 21.8963C9.79233 21.892 8.65086 21.0273 8.12595 19.2489C7.04294 15.5794 5.95756 11.9107 4.87166 8.24203C4.6362 7.4468 4.37783 7.25412 3.55241 7.25175C2.7786 7.24964 2.00507 7.25754 1.23127 7.24911C0.512247 7.24148 0.0157813 6.79109 0.000242059 6.15064C-0.0160873 5.48281 0.475637 5.01689 1.23232 5.00873C2.11121 4.99952 2.99089 4.99214 3.86951 5.01268C5.36154 5.04769 6.52014 5.93215 6.96393 7.35415C7.14171 7.92378 7.34055 8.49026 7.46382 9.07201C7.54968 9.47713 7.77881 9.49661 8.10566 9.49582C11.8335 9.48897 15.5611 9.49134 19.2889 9.49134C21.0825 9.49134 22.8761 9.48108 24.6694 9.49503C26.0848 9.50608 27.0907 10.4906 27.0156 11.7778C27.0006 12.0363 26.925 12.2958 26.8473 12.5457C26.1317 14.8411 25.4124 17.1351 24.6879 19.4279C24.1851 21.0186 23.0223 21.8826 21.3504 21.8944C19.7151 21.906 18.0797 21.897 16.4444 21.897Z" fill="#6E6D79"/>
                        <path d="M12.4012 27.5161C11.167 27.5227 10.1488 26.524 10.1345 25.2928C10.1201 24.0419 11.1528 22.9982 12.3967 23.0066C13.6209 23.0151 14.6422 24.0404 14.6436 25.2623C14.6451 26.4855 13.6261 27.5095 12.4012 27.5161Z" fill="#6E6D79"/>
                        <path d="M22.509 25.2393C22.5193 26.4842 21.5393 27.4971 20.3064 27.5155C19.048 27.5342 18.0272 26.525 18.0277 25.2622C18.0279 24.0208 19.0214 23.0161 20.2572 23.0074C21.4877 22.9984 22.4988 24.0006 22.509 25.2393Z" fill="#6E6D79"/>
                        <circle cx="26.9523" cy="8" r="8" fill="#AE1C9A"/>
                    </svg>
                    <span class="t4-cart-count">{{ $cartQty }}</span>
                </span>
            </a>
        </div>
        <div class="offcanvas offcanvas-start" data-bs-scroll="true" tabindex="-1" id="offcanvasWithBothOptions">
            <div class="offcanvas-body">
                <div class="header-top">
                    <div class="shop-btn">
                        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                    </div>
                </div>
                <form class="header-input" action="{{ url('/search') }}" method="get">
                    <input type="text" name="q" placeholder="Search....">
                </form>
                <div class="category-dropdown">
                    <ul class="category-list">
                        @foreach($categories as $cat)
                        <li class="category-list-item">
                            <a href="{{ url('/category/' . $cat->slug) }}">
                                <div class="dropdown-item d-flex justify-content-between align-items-center">
                                    <div class="dropdown-list-item d-flex">
                                        <span class="dropdown-img">
                                            <img src="{{ storefront_img($cat->image ?? '', $catFallback) }}" alt="{{ $cat->name }}">
                                        </span>
                                        <span class="dropdown-text">{{ $cat->name }}</span>
                                    </div>
                                </div>
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="header-bottom d-lg-block d-none">
        <div class="container">
            <div class="header-nav">
                @if(theme_setting('header.show_category_menu', true))
                <div class="category-menu-section position-relative">
                    <div class="empty position-fixed" onclick="typeof tooglmenu === 'function' && tooglmenu()"></div>
                    <button class="dropdown-btn" type="button" onclick="typeof tooglmenu === 'function' && tooglmenu()">
                        <span class="dropdown-icon">
                            <svg width="14" height="9" viewBox="0 0 14 9" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="14" height="1"/><rect y="8" width="14" height="1"/><rect y="4" width="10" height="1"/></svg>
                        </span>
                        <span class="list-text">All Categories</span>
                    </button>
                    <div class="category-dropdown position-absolute" id="subMenu">
                        <ul class="category-list">
                            @foreach($categories as $cat)
                            <li class="category-list-item">
                                <a href="{{ url('/category/' . $cat->slug) }}">
                                    <div class="dropdown-item">
                                        <div class="dropdown-list-item">
                                            <span class="dropdown-img">
                                                <img src="{{ storefront_img($cat->image ?? '', $catFallback) }}" alt="{{ $cat->name }}">
                                            </span>
                                            <span class="dropdown-text">{{ $cat->name }}</span>
                                        </div>
                                    </div>
                                </a>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                @endif
                @if(theme_setting('header.show_menu', true))
                <div class="header-nav-menu">
                    <ul class="menu-list">
                        @php $primaryItems = $nav_primary ?? (function_exists('nav_menu') ? nav_menu('primary') : collect()); @endphp
                        @if($primaryItems->isNotEmpty())
                            @foreach($primaryItems as $item)
                                <li>
                                    <a href="{{ $item->href }}" @if($item->target === '_blank') target="_blank" rel="noopener" @endif><span class="list-text">{{ $item->title }}</span></a>
                                </li>
                            @endforeach
                        @else
                            <li><a href="{{ url('/') }}"><span class="list-text">Home</span></a></li>
                            <li><a href="{{ url('/shop') }}"><span class="list-text">Shop</span></a></li>
                            <li><a href="{{ collections_index_url() }}"><span class="list-text">Collections</span></a></li>
                            @forelse($headerPages as $page)
                                <li><a href="{{ page_url($page) }}"><span class="list-text">{{ $page->name }}</span></a></li>
                            @empty
                                <li><a href="{{ url('/about') }}"><span class="list-text">About</span></a></li>
                                <li><a href="{{ url('/blog') }}"><span class="list-text">Blog</span></a></li>
                                <li><a href="{{ url('/faq') }}"><span class="list-text">FAQ</span></a></li>
                                <li><a href="{{ url('/contact') }}"><span class="list-text">Contact</span></a></li>
                            @endforelse
                        @endif
                    </ul>
                </div>
                @endif
            </div>
        </div>
    </div>
    </div>
    <div class="header-sticky-spacer" aria-hidden="true"></div>
</header>
<script>
(function () {
    var sticky = document.querySelector('.header-sticky');
    var spacer = document.querySelector('.header-sticky-spacer');
    var topBar = document.querySelector('.header-top-section');
    if (!sticky || !spacer) return;
    function syncHeader() {
        var offset = 0;
        if (topBar) {
            offset = Math.max(0, Math.round(topBar.getBoundingClientRect().bottom));
        }
        sticky.style.top = offset + 'px';
        spacer.style.height = sticky.offsetHeight + 'px';
    }
    syncHeader();
    window.addEventListener('scroll', syncHeader, { passive: true });
    window.addEventListener('resize', syncHeader);
})();
</script>
