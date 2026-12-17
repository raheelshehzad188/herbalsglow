<?php

namespace App\Support;

use App\Models\Admins\Setting;
use Illuminate\Support\Facades\Schema;

/**
 * Store URL prefixes for products, categories, collections, and pages.
 * "none" = /{slug} directly after the domain.
 */
class StorefrontPermalinks
{
    public const PRODUCT_ALLOWED = ['product', 'products', 'none'];
    public const CATEGORY_ALLOWED = ['category', 'categories', 'none'];
    public const COLLECTION_ALLOWED = ['collection', 'collections', 'none'];
    public const PAGE_ALLOWED = ['page', 'pages', 'none'];

    public const PRODUCT_DEFAULT = 'product';
    public const CATEGORY_DEFAULT = 'category';
    public const COLLECTION_DEFAULT = 'collections';
    public const PAGE_DEFAULT = 'pages';

    protected static ?array $cache = null;

    public static function clearCache(): void
    {
        self::$cache = null;
    }

    public static function settingsRow(): ?Setting
    {
        $query = Setting::query();
        if (Schema::hasColumn('setting', 'store_id')) {
            $storeId = StoreContext::id();
            if ($storeId) {
                $query->where('store_id', $storeId);
            }
        }
        $row = $query->orderBy('id')->first();
        return $row ?: Setting::where('id', 1)->first();
    }

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $row = self::settingsRow();
        self::$cache = [
            'product' => self::normalizeProduct($row->product_url_prefix ?? null),
            'category' => self::normalizeCategory($row->category_url_prefix ?? null),
            'collection' => self::normalizeCollection($row->collection_url_prefix ?? null),
            'page' => self::normalizePage($row->page_url_prefix ?? null),
        ];

        return self::$cache;
    }

    public static function productPrefix(): string
    {
        return self::all()['product'];
    }

    public static function categoryPrefix(): string
    {
        return self::all()['category'];
    }

    public static function collectionPrefix(): string
    {
        return self::all()['collection'];
    }

    public static function pagePrefix(): string
    {
        return self::all()['page'];
    }

    public static function normalizeProduct(?string $value): string
    {
        $value = strtolower(trim((string) $value));
        if ($value === '' || $value === 'none' || $value === 'direct' || $value === '/') {
            return 'none';
        }
        return in_array($value, ['product', 'products'], true) ? $value : self::PRODUCT_DEFAULT;
    }

    public static function normalizeCategory(?string $value): string
    {
        $value = strtolower(trim((string) $value));
        if ($value === '' || $value === 'none' || $value === 'direct' || $value === '/') {
            return 'none';
        }
        return in_array($value, ['category', 'categories'], true) ? $value : self::CATEGORY_DEFAULT;
    }

    public static function normalizeCollection(?string $value): string
    {
        $value = strtolower(trim((string) $value));
        if ($value === '' || $value === 'none' || $value === 'direct' || $value === '/') {
            return 'none';
        }
        return in_array($value, ['collection', 'collections'], true) ? $value : self::COLLECTION_DEFAULT;
    }

    public static function normalizePage(?string $value): string
    {
        $value = strtolower(trim((string) $value));
        if ($value === '' || $value === 'none' || $value === 'direct' || $value === '/') {
            return 'none';
        }
        return in_array($value, ['page', 'pages'], true) ? $value : self::PAGE_DEFAULT;
    }

    public static function pathFor(string $type, string $slug, ?string $prefix = null): string
    {
        $slug = trim($slug, " \t\n\r/");
        if ($slug === '') {
            return '/';
        }

        if ($prefix === null) {
            $prefix = match ($type) {
                'product' => self::productPrefix(),
                'category' => self::categoryPrefix(),
                'collection' => self::collectionPrefix(),
                'page' => self::pagePrefix(),
                default => 'none',
            };
        }

        if ($prefix === 'none' || $prefix === '') {
            return '/' . $slug;
        }

        return '/' . $prefix . '/' . $slug;
    }

    public static function indexPath(string $type): string
    {
        $prefix = match ($type) {
            'category' => self::categoryPrefix(),
            'collection' => self::collectionPrefix(),
            default => 'none',
        };
        // Shopify / Zenmart style: /collections/all
        if ($type === 'collection') {
            if ($prefix === 'none' || $prefix === '') {
                return '/collections/all';
            }
            return '/' . $prefix . '/all';
        }
        if ($prefix === 'none' || $prefix === '') {
            return '/shop';
        }
        return '/' . $prefix;
    }

    public static function example(string $type, string $sampleSlug = 'summer-sale'): string
    {
        if ($type === 'page' && $sampleSlug === 'summer-sale') {
            $sampleSlug = 'about-us';
        }
        return url(self::pathFor($type, $sampleSlug));
    }
}
