<?php

namespace App\Support;

use Illuminate\Http\Request;

class ProductUrl
{
    public const ALLOWED = ['product', 'products', 'none'];

    public const DEFAULT = 'product';

    public static function prefix(): string
    {
        return StorefrontPermalinks::productPrefix();
    }

    public static function normalize(?string $value): string
    {
        return StorefrontPermalinks::normalizeProduct($value);
    }

    public static function clearCache(): void
    {
        StorefrontPermalinks::clearCache();
    }

    public static function isProductPrefix(string $segment): bool
    {
        $segment = strtolower(trim($segment));
        return in_array($segment, ['product', 'products'], true);
    }

    public static function pathForSlug(string $slug, ?string $prefix = null): string
    {
        return StorefrontPermalinks::pathFor('product', $slug, $prefix ?? self::prefix());
    }

    /**
     * @return \Illuminate\Http\RedirectResponse|null
     */
    public static function redirectIfNeeded(Request $request, $product)
    {
        if (!is_object($product) && !is_array($product)) {
            return null;
        }

        $canonical = product_path($product);
        $requested = '/' . trim($request->path(), '/');

        if (rtrim($requested, '/') === rtrim($canonical, '/')) {
            return null;
        }

        $segments = explode('/', trim($request->path(), '/'));
        $prefix = self::prefix();

        // Only redirect when current path looks like a product URL variant
        if (count($segments) >= 2 && self::isProductPrefix($segments[0])) {
            return redirect($canonical, 301);
        }
        if ($prefix === 'none' && count($segments) === 1) {
            return null;
        }
        if (count($segments) >= 2 && self::isProductPrefix($segments[0])) {
            return redirect($canonical, 301);
        }

        return null;
    }
}
