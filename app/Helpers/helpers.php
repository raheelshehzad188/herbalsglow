<?php

if (!function_exists('format_amount')) {
    function format_amount($amount = 0) {
        return env('CUR').' '.$amount;
    }
}

if (!function_exists('is_saas_domain')) {
    function is_saas_domain(?string $host = null): bool {
        return \App\Support\DomainResolver::isSaasDomain($host);
    }
}

if (!function_exists('platform_url')) {
    function platform_url(string $path = ''): string {
        $path = ltrim($path, '/');
        $query = '';
        if (strpos($path, '?') !== false) {
            [$path, $query] = explode('?', $path, 2);
        }
        if (\App\Support\DomainResolver::isSaasDomain()) {
            $url = url($path === '' ? '/' : '/' . $path);
        } else {
            $url = url($path === '' ? '/platform' : '/platform/' . $path);
        }
        return $query !== '' ? $url . '?' . $query : $url;
    }
}

if (!function_exists('theme_path')) {
    function theme_path($theme, string $file = 'settings.json'): ?string {
        $id = is_numeric($theme) ? (int) $theme : (int) preg_replace('/\D+/', '', (string) $theme);
        return \App\Support\ThemeRegistry::themePath($id, $file);
    }
}

if (!function_exists('product_path')) {
    function product_path($product): string {
        $slug = trim((string) (is_object($product) ? ($product->slug ?? '') : ($product['slug'] ?? '')));
        if ($slug === '') {
            $slug = trim((string) (is_object($product) ? ($product->shopify_handle ?? '') : ($product['shopify_handle'] ?? '')));
        }
        if ($slug === '') {
            return '/';
        }

        return \App\Support\ProductUrl::pathForSlug($slug);
    }
}

if (!function_exists('product_url_prefix')) {
    function product_url_prefix(): string {
        return \App\Support\ProductUrl::prefix();
    }
}

if (!function_exists('product_url')) {
    function product_url($product): string {
        return url(product_path($product));
    }
}

if (!function_exists('category_path')) {
    function category_path($category): string {
        $slug = trim((string) (is_object($category) ? ($category->slug ?? '') : ($category['slug'] ?? '')));
        return $slug === '' ? '/' : \App\Support\StorefrontPermalinks::pathFor('category', $slug);
    }
}

if (!function_exists('category_url')) {
    function category_url($category): string {
        return url(category_path($category));
    }
}

if (!function_exists('collection_path')) {
    function collection_path($collection): string {
        $slug = trim((string) (is_object($collection) ? ($collection->slug ?? '') : ($collection['slug'] ?? '')));
        return $slug === '' ? '/' : \App\Support\StorefrontPermalinks::pathFor('collection', $slug);
    }
}

if (!function_exists('collection_url')) {
    function collection_url($collection): string {
        return url(collection_path($collection));
    }
}

if (!function_exists('collections_index_url')) {
    function collections_index_url(): string {
        return url(\App\Support\StorefrontPermalinks::indexPath('collection'));
    }
}

if (!function_exists('blog_path')) {
    function blog_path($post): string {
        $articleHandle = trim((string) (is_object($post) ? ($post->shopify_handle ?? '') : ($post['shopify_handle'] ?? '')));
        $blogHandle = trim((string) (is_object($post) ? ($post->shopify_blog_handle ?? '') : ($post['shopify_blog_handle'] ?? '')));
        if ($articleHandle !== '' && $blogHandle !== '') {
            return '/blogs/' . ltrim($blogHandle, '/') . '/' . ltrim($articleHandle, '/');
        }
        $slug = trim((string) (is_object($post) ? ($post->slug ?? '') : ($post['slug'] ?? '')));
        return '/blog/' . ltrim($slug, '/');
    }
}

if (!function_exists('blog_url')) {
    function blog_url($post): string {
        return url(blog_path($post));
    }
}

if (!function_exists('blog_category_path')) {
    function blog_category_path($category): string {
        $handle = trim((string) (is_object($category) ? ($category->shopify_handle ?? '') : ($category['shopify_handle'] ?? '')));
        if ($handle !== '') {
            return '/blogs/' . ltrim($handle, '/');
        }
        $slug = trim((string) (is_object($category) ? ($category->slug ?? '') : ($category['slug'] ?? '')));
        return '/blog_category/' . ltrim($slug, '/');
    }
}

if (!function_exists('blog_category_url')) {
    function blog_category_url($category): string {
        return url(blog_category_path($category));
    }
}

if (!function_exists('theme_setting')) {
    function theme_setting(string $key, $default = null) {
        return \App\Support\ThemeSettings::get($key, $default);
    }
}

if (!function_exists('storefront_themes')) {
    function storefront_themes(): array {
        return \App\Support\ThemeRegistry::all();
    }
}

if (!function_exists('storefront_theme_ids')) {
    function storefront_theme_ids(): array {
        return array_map('intval', array_keys(storefront_themes()));
    }
}

if (!function_exists('storefront_home_layouts')) {
    function storefront_home_layouts($themeId = null): array {
        $id = (int) ($themeId ?: 4);
        return \App\Support\ThemeRegistry::get($id)['homes'] ?? [1 => 'Default home'];
    }
}

if (!function_exists('storefront_home_layout')) {
    function storefront_home_layout($setting = null): int {
        $themeId = (int) ($setting->active_theme ?? 4);
        $allowed = \App\Support\ThemeRegistry::homeIds($themeId);
        $layout = (int) ($setting->home_layout ?? ($allowed[0] ?? 1));
        return in_array($layout, $allowed, true) ? $layout : ($allowed[0] ?? 1);
    }
}

if (!function_exists('theme_color')) {
    function theme_color($setting, string $key, int $themeId = 0): string {
        $map = [
            'primary' => 'primary_color',
            'navigation' => 'navigation_color',
            'button' => 'button_color',
        ];
        $column = $map[$key] ?? $key;
        $value = trim((string) ($setting->{$column} ?? ''));
        if ($value !== '') {
            return $value;
        }
        $id = $themeId ?: (int) ($setting->active_theme ?? 4);
        return (string) (\App\Support\ThemeRegistry::get($id)['colors'][$key] ?? '#111111');
    }
}

if (!function_exists('footer_menu_types')) {
    function footer_menu_types(): array {
        return [
            'footer_policies' => 'Policies',
            'footer_help' => 'Help',
            'footer_information' => 'Information',
        ];
    }
}

if (!function_exists('page_menu_types')) {
    function page_menu_types(): array {
        return array_merge([
            'top_bar' => 'Top Bar',
            'header' => 'Header',
            'quick_links' => 'Quick Links',
        ], footer_menu_types());
    }
}

if (!function_exists('page_url')) {
    function page_url($page): string {
        if (!$page) {
            return url('/');
        }

        if (!empty($page->route)) {
            $route = trim((string) $page->route);
            if ($route === '/') {
                return url('/');
            }

            return url('/' . ltrim($route, '/'));
        }

        $slug = trim((string) ($page->slug ?? ''));
        if ($slug === '') {
            return url('/');
        }

        return url(\App\Support\StorefrontPermalinks::pathFor('page', $slug));
    }
}

if (!function_exists('page_path')) {
    function page_path($page): string {
        if (!$page) {
            return '/';
        }
        if (!empty($page->route)) {
            $route = trim((string) $page->route);
            if ($route === '/') {
                return '/';
            }
            return '/' . ltrim($route, '/');
        }
        $slug = trim((string) ($page->slug ?? ''));
        return $slug === '' ? '/' : \App\Support\StorefrontPermalinks::pathFor('page', $slug);
    }
}

if (!function_exists('footer_menus')) {
    function footer_menus(): array {
        $menus = [];

        foreach (footer_menu_types() as $type => $title) {
            $menus[$type] = [
                'title' => $title,
                'pages' => DB::table('pages')
                    ->where('menu_type', $type)
                    ->where('status', 1)
                    ->orderByRaw('position IS NULL, position ASC')
                    ->orderBy('id', 'ASC')
                    ->get(),
            ];
        }

        return $menus;
    }
}

if (!function_exists('nav_menu')) {
    function nav_menu(string $location) {
        if (!\Illuminate\Support\Facades\Schema::hasTable('menus') || !\Illuminate\Support\Facades\Schema::hasTable('menu_items')) {
            return collect();
        }

        try {
            $query = \App\Models\Admins\Menu::query()
                ->where('location', $location)
                ->where('status', 1);
            $storeId = \App\Support\CurrentStore::id() ?: \App\Support\StoreContext::id();
            if ($storeId && \Illuminate\Support\Facades\Schema::hasColumn('menus', 'store_id')) {
                $query->withoutStore()->where(function ($q) use ($storeId) {
                    $q->where('store_id', $storeId)->orWhereNull('store_id');
                });
            }
            $menu = $query->orderByDesc('id')->first();
            if (!$menu) {
                return collect();
            }

            $items = \App\Models\Admins\MenuItem::where('menu_id', $menu->id)
                ->where('status', 1)
                ->orderBy('sort')
                ->orderBy('id')
                ->get();

            $byParent = [];
            foreach ($items as $item) {
                $pid = (int) ($item->parent_id ?? 0);
                $byParent[$pid][] = $item;
            }

            $attach = function ($parentId) use (&$attach, $byParent) {
                $nodes = collect($byParent[$parentId] ?? []);
                foreach ($nodes as $node) {
                    $node->setRelation('children', $attach((int) $node->id));
                }
                return $nodes;
            };

            return $attach(0);
        } catch (\Throwable $e) {
            return collect();
        }
    }
}

if (!function_exists('img_url')) {
    /**
     * Build image URL from .env IMG_URL (fallback: APP_URL).
     * Use for products, categories, sliders, logos, and all DB-stored paths.
     */
    function img_url($path = ''): string {
        $base = rtrim((string) (env('IMG_URL') ?: config('app.url')), '/');

        if ($path === null || trim((string) $path) === '') {
            return '';
        }

        $path = trim((string) $path);

        if (preg_match('#^https?://#i', $path)) {
            $path = preg_replace('#^(https?://[^/]+)/public/(images|gallery|img)/#i', '$1/$2/', $path);
            if (!preg_match('#^https?://(127\.0\.0\.1|localhost)(:\d+)?/#i', $path)) {
                $path = preg_replace('#^http://#i', 'https://', $path);
            }
            $localFromAbs = preg_replace('#^https?://[^/]+/#i', '', $path);
            $localFromAbs = preg_replace('#^public/#', '', $localFromAbs);
            $localFromAbs = preg_replace('#\?.*$#', '', $localFromAbs);
            if ($localFromAbs !== '' && is_file(public_path($localFromAbs))) {
                return '/' . ltrim($localFromAbs, '/') . '?v=' . @filemtime(public_path($localFromAbs));
            }
            return $path;
        }

        $path = str_replace('\\', '/', $path);
        $path = ltrim($path, '/');

        // Prefer local public file when it exists (admin uploads on local/dev).
        $localRelative = $path;
        if (strpos($localRelative, 'public/') === 0) {
            $localRelative = substr($localRelative, 7);
        }
        $localAbsolute = public_path($localRelative);
        if ($localRelative !== '' && is_file($localAbsolute)) {
            // Root-relative so preview works on current host (not remote APP_URL/IMG_URL).
            return '/' . ltrim($localRelative, '/') . '?v=' . @filemtime($localAbsolute);
        }

        // DB often stores "public/images/..." — serve as /images/... (docroot maps to public/).
        $webPath = $localRelative !== '' ? $localRelative : $path;
        $url = $base . '/' . ltrim($webPath, '/');
        if (!preg_match('#^https?://(127\.0\.0\.1|localhost)(:\d+)?/#i', $url)) {
            $url = preg_replace('#^http://#i', 'https://', $url);
        }

        return $url;
    }
}

if (!function_exists('storefront_img')) {
    function storefront_img($path = '', $fallback = ''): string {
        $path = trim((string) $path);
        if ($path !== '') {
            return img_url($path);
        }
        $fallback = trim((string) $fallback);
        if ($fallback === '') {
            return '';
        }
        if (preg_match('#^(https?:)?//#i', $fallback) || strpos($fallback, '/') === 0) {
            return $fallback;
        }
        return img_url($fallback);
    }
}

if (!function_exists('pdp_safe_style')) {
    function pdp_safe_style($style = ''): string {
        $allowed = [
            'color', 'background-color', 'font-size', 'font-family', 'font-weight',
            'font-style', 'text-align', 'text-decoration', 'line-height',
        ];
        $out = [];
        foreach (explode(';', (string) $style) as $decl) {
            $parts = explode(':', $decl, 2);
            if (count($parts) < 2) {
                continue;
            }
            $prop = strtolower(trim($parts[0]));
            $val = trim($parts[1]);
            if (!in_array($prop, $allowed, true) || $val === '') {
                continue;
            }
            if (preg_match('/expression|javascript|url\s*\(|@import|behavior/i', $val)) {
                continue;
            }
            if (!preg_match('/^[a-z0-9#\s,.\-%()\'"]+$/i', $val)) {
                continue;
            }
            $out[] = $prop . ': ' . $val;
        }

        return implode('; ', $out);
    }
}

if (!function_exists('pdp_safe_html')) {
    function pdp_safe_html($html = ''): string {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }
        $html = preg_replace('#</?(script|iframe|object|embed|link|meta|style|form|input|button|textarea)\b[^>]*>#i', '', $html);
        $html = preg_replace('/\s(on\w+)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]*)/i', '', $html);
        $html = preg_replace_callback('/\sstyle\s*=\s*("|\')(.*?)\1/is', function ($m) {
            $safe = pdp_safe_style($m[2]);
            return $safe === '' ? '' : ' style="' . $safe . '"';
        }, $html);
        $html = str_replace(['“', '”', '„'], '"', $html);
        return $html;
    }
}

if (!function_exists('img_cdn_url')) {
    /**
     * Always build image URL from IMG_URL (no local fallback).
     * Use for header/footer logos so front always loads from CDN/remote.
     */
    function img_cdn_url($path = ''): string {
        $base = rtrim((string) (env('IMG_URL') ?: config('app.url')), '/');

        if ($path === null || trim((string) $path) === '') {
            return '';
        }

        $path = trim((string) $path);

        if (preg_match('#^https?://#i', $path)) {
            if (!preg_match('#^https?://(127\.0\.0\.1|localhost)(:\d+)?/#i', $path)) {
                $path = preg_replace('#^http://#i', 'https://', $path);
            }
            return $path;
        }

        $path = str_replace('\\', '/', ltrim($path, '/'));
        if (strpos($path, 'public/') === 0) {
            $path = substr($path, 7);
        }
        $url = $base . '/' . ltrim($path, '/');

        if (!preg_match('#^https?://(127\.0\.0\.1|localhost)(:\d+)?/#i', $url)) {
            $url = preg_replace('#^http://#i', 'https://', $url);
        }

        return $url;
    }
}

if (!function_exists('custom_assets')) {
    function custom_assets($path = '') {
        return img_url($path);
    }
}

if (!function_exists('client_image_url')) {
    function client_image_url(?string $filename): string {
        if (empty($filename)) {
            return '';
        }

        return img_url('img/clients/' . basename($filename));
    }
}

if (!function_exists('theme3_dummy')) {
    /**
     * Dummy homepage data from public/theme3 mockup.
     */
    function theme3_dummy(?string $key = null) {
        static $data = null;

        if ($data === null) {
            $trendingCategories = [];
            $trendingFile = base_path('public/theme3/sections/trending-data.php');
            if (is_file($trendingFile)) {
                require $trendingFile;
            }

            $data = array_merge(config('theme3_dummy', []), [
                'trending_categories' => $trendingCategories ?? [],
            ]);
        }

        if ($key === null) {
            return $data;
        }

        return $data[$key] ?? null;
    }
}

if (!function_exists('theme3_slider_lines')) {
    function theme3_slider_lines($slide): array {
        if (empty($slide->p)) {
            return [];
        }

        $html = trim((string) $slide->p);

        if (preg_match('/<p[^>]*>/i', $html)) {
            preg_match_all('/<p[^>]*>(.*?)<\/p>/is', $html, $matches);
            if (!empty($matches[1])) {
                return array_values(array_filter(array_map('trim', $matches[1])));
            }
        }

        if (preg_match('/<br\s*\/?>/i', $html)) {
            return array_values(array_filter(array_map('trim', preg_split('/<br\s*\/?>/i', $html))));
        }

        return [$html];
    }
}

if (!function_exists('theme3_slider_banners')) {
    /**
     * Map DB slider rows to bento-banners.php format.
     */
    function theme3_slider_banners($sliders): array {
        $items = $sliders instanceof \Illuminate\Support\Collection ? $sliders : collect($sliders);

        return $items
            ->filter(function ($slide) {
                return !isset($slide->status) || (int) $slide->status === 1;
            })
            ->sortBy(function ($slide) {
                return [(int) ($slide->sort ?? 0), (int) ($slide->id ?? 0)];
            })
            ->values()
            ->map(function ($slide) {
                $image = !empty($slide->image_url)
                    ? $slide->image_url
                    : (!empty($slide->slider_image) ? img_url('img/slider/' . $slide->slider_image) : '');

                return [
                    'image' => $image,
                    'link' => !empty($slide->button) ? $slide->button : url('/shop'),
                    'title' => $slide->heading ?? '',
                    'lines' => theme3_slider_lines($slide),
                    'ga_id' => $slide->ga_id ?? '',
                    'ga_name' => $slide->ga_name ?? '',
                    'title_size' => $slide->title_size ?? '18px',
                ];
            })
            ->filter(function ($banner) {
                return !empty($banner['image']);
            })
            ->values()
            ->all();
    }
}

if (!function_exists('cart_product_unit_price')) {
    function cart_product_unit_price($product): float {
        $list = (float) ($product->selling_price ?? 0);
        $sale = (float) ($product->discount_price ?? 0);

        return ($sale > 0 && ($list <= 0 || $sale < $list)) ? $sale : $list;
    }
}

if (!function_exists('cart_product_list_price')) {
    function cart_product_list_price($product): float {
        $list = (float) ($product->selling_price ?? 0);
        $unit = cart_product_unit_price($product);

        return ($list > $unit) ? $list : $unit;
    }
}

if (!function_exists('theme3_section')) {
    /**
     * Render a public/theme3/sections/*.php file with optional variables.
     */
    function theme3_section(string $name, array $vars = []): void {
        $path = base_path('public/theme3/sections/' . $name . '.php');
        if (!is_file($path)) {
            return;
        }

        extract($vars, EXTR_SKIP);
        include $path;
    }
}

if (!function_exists('seo_site_name')) {
    function seo_site_name($setting = null): string {
        $setting = $setting ?: (object) [];
        return (string) ($setting->site_title ?? $setting->title ?? env('WEB_NAME', 'Store'));
    }
}

if (!function_exists('seo_canonical')) {
    function seo_canonical(?string $url = null): string {
        if ($url && trim($url) !== '') {
            return $url;
        }
        return url()->current();
    }
}

if (!function_exists('seo_organization_schema')) {
    function seo_organization_schema($setting = null): array {
        $setting = $setting ?: \DB::table('setting')->where('id', 1)->first();
        $name = seo_site_name($setting);
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $name,
            'url' => url('/'),
        ];
        if (!empty($setting->logo) || !empty($setting->logo1)) {
            $schema['logo'] = img_url($setting->logo ?? $setting->logo1);
        }
        if (!empty($setting->phone) || !empty($setting->whatsapp)) {
            $schema['telephone'] = (string) ($setting->phone ?? $setting->whatsapp);
        }
        $sameAs = array_values(array_filter([
            $setting->facebook ?? null,
            $setting->instagram ?? null,
            $setting->twitter ?? null,
            $setting->youtube ?? null,
            $setting->tiktok ?? null,
            $setting->pinterest ?? null,
        ]));
        if ($sameAs) {
            $schema['sameAs'] = $sameAs;
        }
        return $schema;
    }
}

if (!function_exists('seo_website_schema')) {
    function seo_website_schema($setting = null): array {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => seo_site_name($setting),
            'url' => url('/'),
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => url('/search') . '?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }
}

if (!function_exists('seo_breadcrumb_schema')) {
    function seo_breadcrumb_schema(array $items): array {
        $list = [];
        $position = 1;
        foreach ($items as $item) {
            if (empty($item['name'])) {
                continue;
            }
            $entry = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => $item['name'],
            ];
            if (!empty($item['item'])) {
                $entry['item'] = $item['item'];
            }
            $list[] = $entry;
        }
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
    }
}

if (!function_exists('seo_product_schema')) {
    function seo_product_schema($product, $meta = null, $brandName = null, $ratingAvg = 0, $ratingCount = 0): array {
        $list = (float) ($product->selling_price ?? 0);
        $sale = (float) ($product->discount_price ?? 0);
        $price = ($sale > 0 && ($list <= 0 || $sale < $list)) ? $sale : ($list > 0 ? $list : $sale);
        $currency = env('CUR_CODE', 'PKR');
        $url = product_url($product);
        $inStock = ((int) ($product->product_quantity ?? $product->stock ?? 0)) > 0;

        $schema = [
            '@context' => 'https://schema.org/',
            '@type' => 'Product',
            'name' => $meta->title ?? $product->product_name,
            'description' => strip_tags((string) ($meta->description ?? $product->short_discriiption ?? $product->product_name)),
            'sku' => (string) ($product->sku ?: ($product->product_code ?: ('P' . $product->id))),
            'image' => [img_url($product->image_one ?? '')],
            'url' => $url,
            'offers' => [
                '@type' => 'Offer',
                'url' => $url,
                'priceCurrency' => $currency,
                'price' => number_format($price, 2, '.', ''),
                'availability' => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
            ],
        ];

        if ($brandName) {
            $schema['brand'] = [
                '@type' => 'Brand',
                'name' => $brandName,
            ];
        }

        if ($ratingCount > 0 && $ratingAvg > 0) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => round($ratingAvg, 1),
                'bestRating' => 5,
                'worstRating' => 1,
                'ratingCount' => (int) $ratingCount,
                'reviewCount' => (int) $ratingCount,
            ];
        }

        return $schema;
    }
}

if (!function_exists('seo_collection_schema')) {
    function seo_collection_schema(string $name, string $description, string $url): array {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $name,
            'description' => strip_tags($description),
            'url' => $url,
        ];
    }
}

if (!function_exists('saas')) {
    function saas($key, $default = '') {
        return \App\Models\SaasSetting::get($key, $default);
    }
}
