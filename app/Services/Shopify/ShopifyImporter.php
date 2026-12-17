<?php

namespace App\Services\Shopify;

use App\Models\Admins\Blog_Category;
use App\Models\Admins\Blog_Post;
use App\Models\Admins\Brand;
use App\Models\Admins\Category;
use App\Models\Admins\Collection;
use App\Models\Admins\Gallerie;
use App\Models\Admins\Order;
use App\Models\Admins\Pages;
use App\Models\Admins\Product;
use App\Models\Admins\Rating;
use App\Models\ShopifyConnection;
use App\Models\ShopifyImportError;
use App\Models\ShopifyImportJob;
use App\Models\ShopifyResourceMap;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ShopifyImporter
{
    /** @var array<int, array{title:string,sku:string,price:string,status:string}> */
    public array $lastBatch = [];

    protected string $resourcePrefix = '';

    protected function mapType(string $type): string
    {
        return $this->resourcePrefix === '' ? $type : $this->resourcePrefix . $type;
    }

    protected function mappedLocal(int $storeId, string $type, $sid): ?int
    {
        return ShopifyResourceMap::findLocal($storeId, $this->mapType($type), $sid);
    }

    protected function mappedRemember(int $storeId, int $connectionId, string $type, $sid, int $localId): void
    {
        ShopifyResourceMap::remember($storeId, $connectionId, $this->mapType($type), $sid, $localId);
    }

    protected function writesShopifyIds(): bool
    {
        return $this->resourcePrefix === '';
    }

    public static function defaultMapping(): array
    {
        return [
            'title' => 'product_name',
            'body_html' => 'product_details',
            'vendor' => 'brand',
            'collection' => 'category',
            'sku' => 'sku',
            'price' => 'selling_price',
            'compare_at_price' => 'discount_price',
            'images' => 'image_one',
        ];
    }

    public function buildPreview(ShopifyConnection $connection, array $config): array
    {
        $gql = app(ShopifyClient::class);
        $types = $config['types'] ?? [];
        $preview = ['samples' => [], 'totals' => []];

        $needsProducts = in_array('products', $types, true)
            || in_array('brands', $types, true)
            || in_array('reviews', $types, true);
        $productCount = $needsProducts ? $gql->productsCount($connection) : 0;
        [$products] = $needsProducts ? $gql->productsPage($connection) : [[], null];
        [$collections] = in_array('collections', $types, true) ? $gql->collectionsPage($connection) : [[], null];
        $blogSummary = in_array('blogs', $types, true) ? $gql->blogsSummary($connection) : ['blogs' => [], 'article_count' => 0];
        [$articles] = in_array('blogs', $types, true) ? $gql->articlesPage($connection, null, 5) : [[], null];
        $pagesCount = in_array('pages', $types, true) ? $gql->pagesCount($connection) : 0;
        [$shopPages] = in_array('pages', $types, true) ? $gql->pagesPage($connection, null, 5) : [[], null];

        $vendors = [];
        $images = 0;
        $variants = 0;
        foreach ($products as $p) {
                if (!empty($p['vendor'])) {
                    $vendors[$p['vendor']] = true;
                }
                $images += count($p['images'] ?? []);
                $variants += count($p['variants'] ?? []);
            }
        if (!$productCount) {
            $productCount = count($products);
        }
        if (!$pagesCount && in_array('pages', $types, true)) {
            $pagesCount = count($shopPages);
        }

        $preview['totals'] = [
            'products' => $productCount,
            'categories' => count($collections),
            'brands' => count($vendors),
            'images' => $productCount ? (int) round($images * max($productCount / max(count($products), 1), 1)) : 0,
            'variants' => $productCount ? (int) round($variants * max($productCount / max(count($products), 1), 1)) : 0,
            'reviews' => in_array('reviews', $types, true) ? $productCount : 0,
            'blog_categories' => count($blogSummary['blogs'] ?? []),
            'blogs' => (int) ($blogSummary['article_count'] ?? 0),
            'pages' => $pagesCount,
        ];

        foreach (array_slice($shopPages, 0, 5) as $page) {
            $preview['samples'][] = [
                'title' => $page['title'] ?? '',
                'vendor' => 'page',
                'sku' => $page['handle'] ?? '',
                'price' => '',
                'status' => !empty($page['is_published']) ? 'published' : 'draft',
            ];
        }
        foreach (array_slice($articles, 0, 5) as $article) {
            $preview['samples'][] = [
                'title' => $article['title'] ?? '',
                'vendor' => $article['blog_title'] ?? '',
                'sku' => '',
                'price' => '',
                'status' => !empty($article['is_published']) ? 'published' : 'draft',
            ];
        }
        if (empty($preview['samples'])) {
        foreach (array_slice($products, 0, 5) as $p) {
            $v = $p['variants'][0] ?? [];
            $preview['samples'][] = [
                'title' => $p['title'] ?? '',
                'vendor' => $p['vendor'] ?? '',
                'sku' => $v['sku'] ?? '',
                'price' => $v['price'] ?? '',
                'status' => $p['status'] ?? '',
            ];
            }
        }
        return $preview;
    }

    public function tick(ShopifyImportJob $job, int $seconds = 8): void
    {
        $this->lastBatch = [];
        $job->refresh();
        if (in_array($job->status, ['completed', 'failed', 'cancelled'], true)) {
            return;
        }
        if ($job->cancel_requested) {
            $job->status = 'cancelled';
            $job->finished_at = now();
            $job->save();
            return;
        }

        $connection = ShopifyConnection::withoutStore()
            ->where('id', $job->connection_id)
            ->where('store_id', $job->store_id)
            ->first();
        if (!$connection || !$connection->isConnected()) {
            $job->status = 'failed';
            $job->finished_at = now();
            $job->save();
            $this->fail($job, 'connection', null, 'Shopify', 'Shopify is not connected.');
            return;
        }

        $client = ShopifyAdminClient::forConnection($connection);
        $gql = app(ShopifyClient::class);
        $cursor = $job->cursor();
        $stage = $cursor['stage'] ?? 'start';
        $deadline = microtime(true) + $seconds;

        try {
            if ($stage === 'start') {
                $types = $job->config()['types'] ?? [];
                $initial = $this->initialImportStage($types);
                $cursor = ['stage' => $initial, 'page_info' => null, 'kind' => 'custom'];
                if ($initial === 'reviews') {
                    $cursor['review_source'] = 'metaobjects';
                }
                $job->status = 'running';
                if (!$job->started_at) {
                    $job->started_at = now();
                }
                $job->setCursor($cursor);
                $job->save();
                $stage = $initial;
            }

            while (microtime(true) < $deadline) {
                $job->refresh();
                if ($job->cancel_requested) {
                    $job->status = 'cancelled';
                    $job->finished_at = now();
                    $job->save();
                    return;
                }
                $cursor = $job->cursor();
                $stage = $cursor['stage'] ?? 'done';
                if ($stage === 'collections') {
                    $this->importCollectionsPage($job, $connection, $gql, $cursor);
                } elseif ($stage === 'blog_categories') {
                    $this->importBlogCategoriesPage($job, $connection, $gql, $cursor);
                } elseif ($stage === 'blog_posts') {
                    $this->importBlogPostsPage($job, $connection, $gql, $cursor);
                } elseif ($stage === 'pages') {
                    $this->importStorePagesPage($job, $connection, $gql, $cursor);
                } elseif ($stage === 'products') {
                    $this->importProductsPage($job, $connection, $gql, $cursor);
                } elseif ($stage === 'reviews') {
                    $this->importReviewsPage($job, $connection, $cursor);
                } elseif ($stage === 'orders') {
                    $this->importOrdersPage($job, $connection, $client, $cursor);
                } else {
                    $this->finish($job, $connection);
                    return;
                }
                $job->refresh();
            }
        } catch (\Throwable $e) {
            $this->fail($job, 'job', null, 'Import', $this->safe($e->getMessage()));
            if ($this->isAuthError($e)) {
                $connection->status = 'invalid';
                $connection->save();
                $job->status = 'failed';
                $job->finished_at = now();
                $job->save();
            }
        }
    }

    protected function importCollectionsPage(ShopifyImportJob $job, $connection, $gql, array $cursor): void
    {
        $config = $job->config();
        $types = $config['types'] ?? [];
        if (!in_array('collections', $types, true)) {
            $cursor['stage'] = $this->stageAfterCollections($types);
            $cursor['page_info'] = null;
            $job->setCursor($cursor);
            $job->save();
            return;
        }
        [$items, $next] = $gql->collectionsPage($connection, $cursor['page_info'] ?? null);
        foreach ($items as $col) {
            $this->upsertCategory($job, $connection, $col);
            $this->bump($job, 'categories', 'done');
        }
        if ($next) {
            $cursor['page_info'] = $next;
            $job->setCursor($cursor);
            $job->save();
            return;
        }
        $cursor['stage'] = $this->stageAfterCollections($types);
        $cursor['page_info'] = null;
        unset($cursor['kind']);
        $job->setCursor($cursor);
        $job->save();
    }

    protected function importBlogCategoriesPage(ShopifyImportJob $job, $connection, $gql, array $cursor): void
    {
        $config = $job->config();
        $types = $config['types'] ?? [];
        if (!in_array('blogs', $types, true) || !Schema::hasTable('post_categories')) {
            $cursor['stage'] = $this->stageAfterBlogCategories($types);
            $cursor['page_info'] = null;
            $job->setCursor($cursor);
            $job->save();
            return;
        }
        [$items, $next] = $gql->blogsPage($connection, $cursor['page_info'] ?? null);
        foreach ($items as $blog) {
            $this->upsertBlogCategory($job, $connection, $blog);
            $this->bump($job, 'blog_categories', 'done');
        }
        if ($next) {
            $cursor['page_info'] = $next;
            $job->setCursor($cursor);
            $job->save();
            return;
        }
        $cursor['stage'] = 'blog_posts';
        $cursor['page_info'] = null;
        $job->setCursor($cursor);
        $job->save();
    }

    protected function importBlogPostsPage(ShopifyImportJob $job, $connection, $gql, array $cursor): void
    {
        $config = $job->config();
        $types = $config['types'] ?? [];
        if (!in_array('blogs', $types, true) || !Schema::hasTable('posts')) {
            $cursor['stage'] = $this->stageAfterBlogPosts($types);
            $cursor['page_info'] = null;
            $job->setCursor($cursor);
            $job->save();
            return;
        }
        [$items, $next] = $gql->articlesPage($connection, $cursor['page_info'] ?? null, 20);
        foreach ($items as $article) {
            $this->upsertBlogPost($job, $connection, $article);
            $this->bump($job, 'blogs', 'done');
        }
        if ($next) {
            $cursor['page_info'] = $next;
            $job->setCursor($cursor);
            $job->save();
            return;
        }
        $cursor['stage'] = $this->stageAfterBlogPosts($types);
        $cursor['page_info'] = null;
        $job->setCursor($cursor);
        $job->save();
    }

    protected function importStorePagesPage(ShopifyImportJob $job, $connection, $gql, array $cursor): void
    {
        $config = $job->config();
        $types = $config['types'] ?? [];
        if (!in_array('pages', $types, true) || !Schema::hasTable('pages')) {
            $cursor['stage'] = $this->stageAfterPages($types);
            $cursor['page_info'] = null;
            $job->setCursor($cursor);
            $job->save();
            return;
        }
        [$items, $next] = $gql->pagesPage($connection, $cursor['page_info'] ?? null, 25);
        foreach ($items as $page) {
            $this->upsertStorePage($job, $connection, $page);
            $this->bump($job, 'pages', 'done');
        }
        if ($next) {
            $cursor['page_info'] = $next;
            $job->setCursor($cursor);
            $job->save();
            return;
        }
        $cursor['stage'] = $this->stageAfterPages($types);
        $cursor['page_info'] = null;
        $job->setCursor($cursor);
        $job->save();
    }

    protected function importProductsPage(ShopifyImportJob $job, $connection, $gql, array $cursor): void
    {
        $config = $job->config();
        $types = $config['types'] ?? [];
        if (!in_array('products', $types, true) && !in_array('brands', $types, true)) {
            $cursor['stage'] = $this->stageAfterProducts($types);
            $cursor['page_info'] = null;
            $job->setCursor($cursor);
            $job->save();
            return;
        }
        [$items, $next] = $gql->productsPage($connection, $cursor['page_info'] ?? null, 10);
        foreach ($items as $product) {
            $this->importOneProduct($job, $connection, $gql, $product);
        }
        // Re-read cursor so per-item state (e.g. brands_seen) is not wiped.
        $cursor = $job->cursor();
        $cursor['stage'] = 'products';
        if ($next) {
            $cursor['page_info'] = $next;
            $job->setCursor($cursor);
            $job->save();
            return;
        }
        $cursor['stage'] = $this->stageAfterProducts($types);
        $cursor['page_info'] = null;
        $job->setCursor($cursor);
        $job->save();
    }

    protected function importOrdersPage(ShopifyImportJob $job, $connection, $client, array $cursor): void
    {
        $config = $job->config();
        if (!in_array('orders', $config['types'] ?? [], true) || !Schema::hasTable('custom_order')) {
            $cursor['stage'] = 'done';
            $job->setCursor($cursor);
            $job->save();
            return;
        }
        $query = ['limit' => 50, 'status' => 'any'];
        [$items, $next] = $client->page('orders.json', 'orders', $query, $cursor['page_info'] ?? null);
        foreach ($items as $order) {
            $this->upsertOrder($job, $connection, $order);
        }
        if ($next) {
            $cursor['page_info'] = $next;
            $job->setCursor($cursor);
            $job->save();
            return;
        }
        $cursor['stage'] = 'done';
        $job->setCursor($cursor);
        $job->save();
    }

    protected function importOneProduct(ShopifyImportJob $job, $connection, ShopifyClient $gql, array $sp): void
    {
        $config = $job->config();
        $types = $config['types'] ?? [];
        $opt = $config['options'] ?? [];
        $mode = $job->duplicate_mode ?: 'update';
        $storeId = (int) $job->store_id;
        $name = $sp['title'] ?? 'Untitled';
        $sid = (string) ($sp['id'] ?? '');

        try {
            if (in_array('brands', $types, true) && !empty($sp['vendor'])) {
                $imageUrl = $sp['images'][0]['src'] ?? null;
                $this->upsertBrand($job, $connection, $sp['vendor'], is_string($imageUrl) ? $imageUrl : null);
            }
            if (!in_array('products', $types, true)) {
                return;
            }

            $variants = $sp['variants'] ?? [];
            $first = $variants[0] ?? [];

            $existingId = $this->mappedLocal($storeId, 'product', $sid);
            if (!$existingId && $this->writesShopifyIds() && Schema::hasColumn('products', 'shopify_product_id')) {
                $existingId = Product::withoutStore()
                    ->where('store_id', $storeId)
                    ->where('shopify_product_id', $sid)
                    ->value('id');
            }
            if ($existingId && $mode === 'skip') {
                $this->bump($job, 'products', 'skipped');
                $this->noteBatch($name, $first['sku'] ?? '', (string) ($first['price'] ?? ''), 'skipped');
                if (in_array('reviews', $types, true)) {
                    $this->importProductReviews($job, $connection, $gql, $sp, $sid);
                }
                return;
            }

            $product = null;
            if ($existingId && $mode !== 'duplicate') {
                $product = Product::withoutStore()->where('store_id', $storeId)->where('id', $existingId)->first();
            }
            if (!$product) {
                $product = new Product();
                $product->store_id = $storeId;
                $product->status = 1;
                $product->New_Arrival = 1;
            } elseif ($mode === 'update') {
                // keep
            }

            $price = $first['price'] ?? 0;
            $compare = $first['compare_at_price'] ?? null;
            $selling = $compare ?: $price;
            $discount = $compare ? $price : 0;
            if (empty($opt['import_pricing'])) {
                $selling = $product->selling_price ?: $selling;
                $discount = $product->discount_price ?: $discount;
            }

            $brandId = null;
            if (!empty($sp['vendor'])) {
                $brandId = $this->mappedLocal($storeId, 'vendor', md5(strtolower($sp['vendor'])));
            }
            $catId = $this->firstMappedCollection($storeId, $sp);

            $product->product_name = $name;
            $handle = self::normalizeHandle($sp['handle'] ?? null, $name);
            $product->slug = $this->uniqueStoreSlug('products', $storeId, $handle, $product->id ?? null);
            if ($this->writesShopifyIds() && Schema::hasColumn('products', 'shopify_product_id')) {
                $product->shopify_product_id = $sid;
            }
            if ($this->writesShopifyIds() && Schema::hasColumn('products', 'shopify_handle')) {
                $product->shopify_handle = $handle;
            }
            if (Schema::hasColumn('products', 'ptype') && isset($sp['product_type'])) {
                $product->ptype = $sp['product_type'] ?: null;
            }
            if ($catId) {
                $product->category_id = $catId;
            }
            if ($brandId) {
                $product->brand = $brandId;
            }
            if (!empty($opt['import_descriptions'])) {
                $product->product_details = $sp['body_html'] ?? '';
                $product->short_discriiption = Str::limit(strip_tags($sp['body_html'] ?? $name), 180);
            }
            if (in_array('tags', $types, true)) {
                $product->tags = $sp['tags'] ?? '';
            }
            if (!empty($opt['import_sku'])) {
                $product->sku = $first['sku'] ?? null;
                $product->product_code = $first['barcode'] ?? ($first['sku'] ?? ('SH' . $sid));
            }
            if (!empty($opt['import_pricing'])) {
                $product->selling_price = $selling;
                $product->discount_price = $discount;
            }
            if (in_array('inventory', $types, true) && !empty($opt['import_inventory'])) {
                $qty = 0;
                foreach ($variants as $v) {
                    $qty += (int) ($v['inventory_quantity'] ?? 0);
                }
                $product->product_quantity = $qty;
            }
            if (in_array('options', $types, true) && !empty($sp['options'])) {
                $bits = [];
                foreach ($sp['options'] as $option) {
                    $bits[] = ($option['name'] ?? 'Option') . ': ' . implode(', ', $option['values'] ?? []);
                }
                $product->size = implode(' | ', $bits);
            }
            $product->status = (($sp['status'] ?? '') === 'active') ? 1 : 0;
            $product->save();

            $this->mappedRemember($storeId, (int) $connection->id, 'product', $sid, (int) $product->id);
            if (in_array('seo', $types, true)) {
                $this->upsertProductMeta($storeId, (int) $product->id, $sp);
                $this->bump($job, 'seo', 'done');
            }
            if (in_array('reviews', $types, true)) {
                $this->importProductReviews($job, $connection, $gql, $sp, $sid);
            }
            if ($existingId && $mode === 'update') {
                $this->bump($job, 'products', 'updated');
                $this->noteBatch($name, $first['sku'] ?? '', (string) ($price ?? ''), 'updated');
            } else {
                $this->bump($job, 'products', 'imported');
                $this->noteBatch($name, $first['sku'] ?? '', (string) ($price ?? ''), 'imported');
            }

            if (in_array('images', $types, true) && !empty($opt['import_images'])) {
                $this->importImages($job, $connection, $product, $sp['images'] ?? []);
            }

            if (in_array('variants', $types, true) && !empty($opt['import_variants'])) {
                foreach (array_slice($variants, 1) as $variant) {
                    $this->importExtraVariant($job, $connection, $product, $sp, $variant, $mode);
                }
                $this->bump($job, 'variants', 'done', count($variants));
                if ($first) {
                    $this->mappedRemember($storeId, (int) $connection->id, 'variant', $first['id'] ?? '', (int) $product->id);
                }
            }
        } catch (\Throwable $e) {
            $this->fail($job, 'product', $sid, $name, $this->safe($e->getMessage()));
            $this->bump($job, 'products', 'failed');
            $this->noteBatch($name, '', '', 'failed');
        }
    }

    protected function importExtraVariant(ShopifyImportJob $job, $connection, Product $parent, array $sp, array $variant, string $mode): void
    {
        $storeId = (int) $job->store_id;
        $vid = (string) ($variant['id'] ?? '');
        $existing = $this->mappedLocal($storeId, 'variant', $vid);
        if ($existing && $mode === 'skip') {
            $this->bump($job, 'products', 'skipped');
            return;
        }
        $title = ($sp['title'] ?? 'Product') . ' - ' . ($variant['title'] ?? 'Variant');
        $p = null;
        if ($existing && $mode !== 'duplicate') {
            $p = Product::withoutStore()->where('store_id', $storeId)->where('id', $existing)->first();
        }
        if (!$p) {
            $p = new Product();
            $p->store_id = $storeId;
        }
        $p->product_name = $title;
        $parentHandle = $parent->shopify_handle ?: $parent->slug ?: self::normalizeHandle($sp['handle'] ?? null, $sp['title'] ?? 'product');
        $variantBit = Str::slug($variant['title'] ?? $vid);
        $p->slug = $this->uniqueStoreSlug('products', $storeId, $parentHandle . '-' . $variantBit, $p->id ?? null);
        if ($this->writesShopifyIds() && Schema::hasColumn('products', 'shopify_product_id')) {
            $p->shopify_product_id = $vid;
        }
        $p->category_id = $parent->category_id;
        $p->brand = $parent->brand;
        $p->sku = $variant['sku'] ?? null;
        $p->product_code = $variant['barcode'] ?? ($variant['sku'] ?? ('SHV' . $vid));
        $p->selling_price = $variant['compare_at_price'] ?: $variant['price'] ?? 0;
        $p->discount_price = !empty($variant['compare_at_price']) ? $variant['price'] : 0;
        $p->product_quantity = (int) ($variant['inventory_quantity'] ?? 0);
        $p->status = $parent->status;
        $p->image_one = $parent->image_one;
        $p->save();
        $this->mappedRemember($storeId, (int) $connection->id, 'variant', $vid, (int) $p->id);
    }

    protected function importImages(ShopifyImportJob $job, $connection, Product $product, array $images): void
    {
        usort($images, function ($a, $b) {
            return ((int) ($a['position'] ?? 0)) <=> ((int) ($b['position'] ?? 0));
        });
        $dir = public_path('images/products/imports/' . $job->store_id);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $gallery = [];
        foreach ($images as $i => $img) {
            $src = $img['src'] ?? '';
            if (!$src) {
                continue;
            }
            $imgId = (string) ($img['id'] ?? '');
            if ($imgId && $this->mappedLocal((int) $job->store_id, 'image', $imgId)) {
                $this->bump($job, 'images', 'skipped');
                continue;
            }
            try {
                $imageSid = (string) ($img['id'] ?? '');
                if ($imageSid && $this->mappedLocal((int) $job->store_id, 'image', $imageSid)) {
                    $this->bump($job, 'images', 'skipped');
                    continue;
                }
                $local = $this->downloadImage($src, $dir, $product->id . '-' . $i);
                if (!$local) {
                    continue;
                }
                $rel = 'public/images/products/imports/' . $job->store_id . '/' . $local;
                if ($i === 0) {
                    $product->image_one = $rel;
                    $product->save();
                } else {
                    $gallery[] = $rel;
                    if (Schema::hasTable('galleries')) {
                        $g = new Gallerie();
                        $g->product_id = $product->id;
                        $g->photo = $rel;
                        if (Schema::hasColumn('galleries', 'store_id')) {
                            $g->store_id = $job->store_id;
                        }
                        $g->save();
                    }
                }
                $this->bump($job, 'images', 'imported');
                $this->mappedRemember((int) $job->store_id, (int) $connection->id, 'image', $img['id'] ?? $i, (int) $product->id);
            } catch (\Throwable $e) {
                $this->fail($job, 'image', $img['id'] ?? null, $product->product_name, $this->safe($e->getMessage()));
                $this->bump($job, 'images', 'failed');
            }
        }
        if ($gallery && Schema::hasColumn('products', 'gallary_images')) {
            $product->gallary_images = implode(',', $gallery);
            $product->save();
        }
    }

    protected function downloadImage(string $url, string $dir, string $basename): ?string
    {
        $ctx = stream_context_create(['http' => ['timeout' => 25, 'follow_location' => 1], 'ssl' => ['verify_peer' => true]]);
        $bin = @file_get_contents($url, false, $ctx);
        if (!$bin) {
            return null;
        }
        $ext = 'jpg';
        $path = parse_url($url, PHP_URL_PATH);
        if (preg_match('/\.(jpe?g|png|webp|gif)/i', (string) $path, $m)) {
            $ext = strtolower($m[1]);
            if ($ext === 'jpeg') {
                $ext = 'jpg';
            }
        }
        $file = $basename . '.' . $ext;
        file_put_contents($dir . '/' . $file, $bin);
        return $file;
    }

    protected function upsertCategory(ShopifyImportJob $job, $connection, array $col): void
    {
        $storeId = (int) $job->store_id;
        $sid = (string) ($col['id'] ?? '');
        $name = $col['title'] ?? 'Collection';
        $mode = $job->duplicate_mode ?: 'update';
        try {
            $existing = $this->mappedLocal($storeId, 'collection', $sid);
            if ($existing && $mode === 'skip') {
                $this->bump($job, 'categories', 'skipped');
                return;
            }

            $useCollectionsTable = Schema::hasTable('collections');
            $cat = null;

            if ($useCollectionsTable) {
                if ($existing && $mode !== 'duplicate') {
                    $cat = Collection::withoutStore()->where('store_id', $storeId)->where('id', $existing)->first();
                }
                if (!$cat) {
                    $cat = new Collection();
                    $cat->store_id = $storeId;
                    $cat->status = 1;
                    $this->bump($job, 'categories', 'imported');
                } else {
                    $this->bump($job, 'categories', 'updated');
                }
                $table = 'collections';
            } else {
                if ($existing && $mode !== 'duplicate') {
                    $cat = Category::withoutStore()->where('store_id', $storeId)->where('id', $existing)->first();
                }
                if (!$cat) {
                    $cat = new Category();
                    $cat->store_id = $storeId;
                    $cat->status = 1;
                    $this->bump($job, 'categories', 'imported');
                } else {
                    $this->bump($job, 'categories', 'updated');
                }
                $table = 'categories';
            }

            $cat->name = $name;
            $handle = self::normalizeHandle($col['handle'] ?? null, $name);
            $cat->slug = $this->uniqueStoreSlug($table, $storeId, $handle, $cat->id ?? null);
            if ($this->writesShopifyIds() && Schema::hasColumn($table, 'shopify_collection_id')) {
                $cat->shopify_collection_id = $sid;
            }
            if ($this->writesShopifyIds() && Schema::hasColumn($table, 'shopify_handle')) {
                $cat->shopify_handle = $handle;
            }
            $cat->short_description = Str::limit(strip_tags($col['body_html'] ?? ''), 250);
            if (!empty($col['image']['src'])) {
                $dir = public_path('images/categories/imports/' . $storeId);
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $file = $this->downloadImage($col['image']['src'], $dir, $sid);
                if ($file) {
                    $cat->image = 'public/images/categories/imports/' . $storeId . '/' . $file;
                }
            }
            $cat->save();
            $this->mappedRemember($storeId, (int) $connection->id, 'collection', $sid, (int) $cat->id);
            $types = $job->config()['types'] ?? [];
            if (!$useCollectionsTable && in_array('seo', $types, true)) {
                $this->upsertCategoryMeta($storeId, (int) $cat->id, $col);
            }
        } catch (\Throwable $e) {
            $this->fail($job, 'collection', $sid, $name, $this->safe($e->getMessage()));
            $this->bump($job, 'categories', 'failed');
        }
    }

    protected function upsertBrand(ShopifyImportJob $job, $connection, string $vendor, ?string $imageUrl = null): void
    {
        $storeId = (int) $job->store_id;
        $key = md5(strtolower($vendor));
        $mode = $job->duplicate_mode ?: 'update';
        try {
            $cursor = $job->cursor();
            $seen = $cursor['brands_seen'] ?? [];
            $alreadySeen = !empty($seen[$key]);

            $existing = $this->mappedLocal($storeId, 'vendor', $key);
            if ($existing && $mode === 'skip') {
                return;
            }
            $brand = null;
            if ($existing && $mode !== 'duplicate') {
                $brand = Brand::withoutStore()->where('store_id', $storeId)->where('id', $existing)->first();
            }
            if (!$brand) {
                $brand = Brand::withoutStore()
                    ->where('store_id', $storeId)
                    ->whereRaw('LOWER(name) = ?', [strtolower($vendor)])
                    ->first();
            }
            $isNew = false;
            if (!$brand) {
                $brand = new Brand();
                $brand->store_id = $storeId;
                $brand->status = 1;
                $isNew = true;
            }
            $brand->name = $vendor;
            $brand->slug = $this->uniqueStoreSlug('brands', $storeId, $vendor, $brand->id ?? null);

            // Shopify vendors have no logo API — use the first product image for that vendor.
            if ($imageUrl && Schema::hasColumn('brands', 'image') && empty($brand->image)) {
                $dir = public_path('images/brands/imports/' . $storeId);
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $file = $this->downloadImage($imageUrl, $dir, $key);
                if ($file) {
                    $brand->image = 'public/images/brands/imports/' . $storeId . '/' . $file;
                }
            }

            $brand->save();
            $this->mappedRemember($storeId, (int) $connection->id, 'vendor', $key, (int) $brand->id);

            if (!$alreadySeen) {
                $this->bump($job, 'brands', $isNew ? 'imported' : 'updated');
                $seen[$key] = 1;
                $cursor['brands_seen'] = $seen;
                $job->setCursor($cursor);
                $job->save();
            }
        } catch (\Throwable $e) {
            $this->fail($job, 'vendor', $key, $vendor, $this->safe($e->getMessage()));
            $this->bump($job, 'brands', 'failed');
        }
    }

    protected function upsertOrder(ShopifyImportJob $job, $connection, array $order): void
    {
        $storeId = (int) $job->store_id;
        $sid = (string) ($order['id'] ?? '');
        $mode = $job->duplicate_mode ?: 'update';
        try {
            $existing = $this->mappedLocal($storeId, 'order', $sid);
            if ($existing && $mode === 'skip') {
                $this->bump($job, 'orders', 'skipped');
                return;
            }
            $row = null;
            if ($existing && $mode !== 'duplicate') {
                $row = Order::withoutStore()->where('store_id', $storeId)->where('id', $existing)->first();
            }
            if (!$row) {
                $row = new Order();
                $row->store_id = $storeId;
                $this->bump($job, 'orders', 'imported');
            } else {
                $this->bump($job, 'orders', 'updated');
            }
            $item = $order['line_items'][0] ?? [];
            $addr = $order['shipping_address'] ?? $order['billing_address'] ?? [];
            $row->product_name = $item['title'] ?? ('Order ' . ($order['name'] ?? $sid));
            $row->customer_name = trim(($order['customer']['first_name'] ?? '') . ' ' . ($order['customer']['last_name'] ?? '')) ?: ($addr['name'] ?? 'Customer');
            $row->price = $order['total_price'] ?? 0;
            $row->mobile_number = $addr['phone'] ?? ($order['phone'] ?? '');
            $row->quantity = (int) ($item['quantity'] ?? 1);
            $row->address = trim(($addr['address1'] ?? '') . ' ' . ($addr['city'] ?? ''));
            $row->status = $order['financial_status'] ?? 'pending';
            $row->save();
            $this->mappedRemember($storeId, (int) $connection->id, 'order', $sid, (int) $row->id);
        } catch (\Throwable $e) {
            $this->fail($job, 'order', $sid, $order['name'] ?? 'Order', $this->safe($e->getMessage()));
            $this->bump($job, 'orders', 'failed');
        }
    }

    protected function firstMappedCollection(int $storeId, array $sp): ?int
    {
        foreach ($sp['collection_ids'] ?? [] as $cid) {
            $local = $this->mappedLocal($storeId, 'collection', $cid);
            if ($local) {
                return $local;
            }
        }
        return ShopifyResourceMap::withoutStore()
            ->where('store_id', $storeId)
            ->where('resource_type', $this->mapType('collection'))
            ->value('local_id');
    }

    protected function stageAfterCollections(array $types): string
    {
        if (in_array('blogs', $types, true)) {
            return 'blog_categories';
        }
        if (in_array('pages', $types, true)) {
            return 'pages';
        }
        if (in_array('products', $types, true) || in_array('brands', $types, true)) {
            return 'products';
        }
        return $this->stageAfterPages($types);
    }

    protected function stageAfterBlogCategories(array $types): string
    {
        if (in_array('blogs', $types, true)) {
            return 'blog_posts';
        }
        return $this->stageAfterBlogPosts($types);
    }

    protected function stageAfterBlogPosts(array $types): string
    {
        if (in_array('pages', $types, true)) {
            return 'pages';
        }
        return $this->stageAfterPages($types);
    }

    protected function stageAfterPages(array $types): string
    {
        if (in_array('products', $types, true) || in_array('brands', $types, true)) {
            return 'products';
        }
        return $this->stageAfterProducts($types);
    }

    protected function stageAfterProducts(array $types): string
    {
        if (in_array('reviews', $types, true)) {
            return 'reviews';
        }
        return in_array('orders', $types, true) ? 'orders' : 'done';
    }

    protected function initialImportStage(array $types): string
    {
        if (in_array('collections', $types, true)) {
            return 'collections';
        }
        if (in_array('blogs', $types, true)) {
            return 'blog_categories';
        }
        if (in_array('pages', $types, true)) {
            return 'pages';
        }
        if (in_array('products', $types, true) || in_array('brands', $types, true)) {
            return 'products';
        }
        if (in_array('reviews', $types, true)) {
            return 'reviews';
        }
        return in_array('orders', $types, true) ? 'orders' : 'done';
    }

    protected function upsertBlogCategory(ShopifyImportJob $job, $connection, array $blog): void
    {
        $storeId = (int) $job->store_id;
        $sid = (string) ($blog['id'] ?? '');
        $title = trim((string) ($blog['title'] ?? 'Blog'));
        $mode = $job->duplicate_mode ?: 'update';
        try {
            $existing = $sid !== '' ? $this->mappedLocal($storeId, 'blog', $sid) : null;
            if ($existing && $mode === 'skip') {
                $this->bump($job, 'blog_categories', 'skipped');
                return;
            }
            $row = null;
            if ($existing && $mode !== 'duplicate') {
                $row = Blog_Category::find($existing);
            }
            if (!$row) {
                $row = new Blog_Category();
                $this->bump($job, 'blog_categories', 'imported');
            } else {
                $this->bump($job, 'blog_categories', 'updated');
            }
            $handle = self::normalizeHandle($blog['handle'] ?? null, $title);
            $slug = $this->uniqueTableSlug('post_categories', $handle, $row->id ?? null);
            if (Schema::hasColumn('post_categories', 'shopify_handle')) {
                $row->shopify_handle = $handle;
            }
            if (Schema::hasColumn('post_categories', 'shopify_blog_id') && $sid !== '') {
                $row->shopify_blog_id = $sid;
            }
            if (Schema::hasColumn('post_categories', 'title_english')) {
                $row->title_english = $title;
            }
            if (Schema::hasColumn('post_categories', 'name')) {
                $row->name = $title;
            }
            if (Schema::hasColumn('post_categories', 'slug')) {
                $row->slug = $slug;
            }
            if (Schema::hasColumn('post_categories', 'title')) {
                $row->title = $blog['seo_title'] ?: $title;
            }
            if (Schema::hasColumn('post_categories', 'description')) {
                $row->description = $blog['seo_description'] ?? '';
            }
            $row->save();
            if ($sid !== '') {
                $this->mappedRemember($storeId, (int) $connection->id, 'blog', $sid, (int) $row->id);
            }
        } catch (\Throwable $e) {
            $this->fail($job, 'blog', $sid, $title, $this->safe($e->getMessage()));
            $this->bump($job, 'blog_categories', 'failed');
        }
    }

    protected function upsertBlogPost(ShopifyImportJob $job, $connection, array $article): void
    {
        $storeId = (int) $job->store_id;
        $sid = (string) ($article['id'] ?? '');
        $title = trim((string) ($article['title'] ?? 'Article'));
        $mode = $job->duplicate_mode ?: 'update';
        try {
            $existing = $sid !== '' ? $this->mappedLocal($storeId, 'article', $sid) : null;
            if ($existing && $mode === 'skip') {
                $this->bump($job, 'blogs', 'skipped');
                return;
            }
            $row = null;
            if ($existing && $mode !== 'duplicate') {
                $row = Blog_Post::find($existing);
            }
            if (!$row) {
                $row = new Blog_Post();
                $this->bump($job, 'blogs', 'imported');
            } else {
                $this->bump($job, 'blogs', 'updated');
            }
            $handle = self::normalizeHandle($article['handle'] ?? null, $title);
            $blogHandle = self::normalizeHandle($article['blog_handle'] ?? null, (string) ($article['blog_title'] ?? 'blog'));
            $slug = $this->uniqueTableSlug('posts', $handle, $row->id ?? null);
            if (Schema::hasColumn('posts', 'shopify_handle')) {
                $row->shopify_handle = $handle;
            }
            if (Schema::hasColumn('posts', 'shopify_blog_handle')) {
                $row->shopify_blog_handle = $blogHandle;
            }
            if (Schema::hasColumn('posts', 'shopify_article_id') && $sid !== '') {
                $row->shopify_article_id = $sid;
            }
            if (Schema::hasColumn('posts', 'title_english')) {
                $row->title_english = $title;
            }
            if (Schema::hasColumn('posts', 'title')) {
                $row->title = $title;
            }
            if (Schema::hasColumn('posts', 'slug')) {
                $row->slug = $slug;
            }
            $body = (string) ($article['body_html'] ?? '');
            if (Schema::hasColumn('posts', 'description_english')) {
                $row->description_english = $body;
            }
            if (Schema::hasColumn('posts', 'content')) {
                $row->content = $body;
            }
            if (Schema::hasColumn('posts', 'status')) {
                $published = !empty($article['is_published']);
                if (!$published && !empty($article['published_at'])) {
                    $published = true;
                }
                $row->status = $published ? 1 : 0;
            }
            $blogSid = (string) ($article['blog_id'] ?? '');
            if ($blogSid !== '' && Schema::hasColumn('posts', 'category_id')) {
                $localBlog = $this->mappedLocal($storeId, 'blog', $blogSid);
                if ($localBlog) {
                    $row->category_id = $localBlog;
                }
            }
            $seoTitle = trim((string) ($article['seo_title'] ?? ''));
            $seoDesc = trim((string) ($article['seo_description'] ?? ''));
            if (Schema::hasColumn('posts', 'title') && $seoTitle !== '') {
                $row->title = $seoTitle;
            }
            if (Schema::hasColumn('posts', 'description') && $seoDesc !== '') {
                $row->description = $seoDesc;
            }
            if (Schema::hasColumn('posts', 'keywords')) {
                $tags = $article['tags'] ?? [];
                $row->keywords = is_array($tags) ? implode(', ', $tags) : (string) $tags;
            }
            if (!empty($article['image']['src']) && Schema::hasColumn('posts', 'image')) {
                $dir = public_path('images/blogs/imports/' . $storeId);
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $local = $this->downloadImage($article['image']['src'], $dir, ($row->id ?: $sid) . '-feat');
                if ($local) {
                    $row->image = 'public/images/blogs/imports/' . $storeId . '/' . $local;
                }
            }
            if (!$row->exists && !empty($article['published_at']) && Schema::hasColumn('posts', 'created_at')) {
                try {
                    $row->created_at = \Carbon\Carbon::parse($article['published_at']);
                } catch (\Throwable $e) {
                }
            }
            $row->updated_at = now();
            if (!$row->exists && empty($row->created_at)) {
                $row->created_at = now();
            }
            $row->save();
            if ($sid !== '') {
                $this->mappedRemember($storeId, (int) $connection->id, 'article', $sid, (int) $row->id);
            }
            $this->noteBatch($title, $article['blog_title'] ?? '', '', !empty($article['is_published']) ? 'published' : 'draft');
        } catch (\Throwable $e) {
            $this->fail($job, 'article', $sid, $title, $this->safe($e->getMessage()));
            $this->bump($job, 'blogs', 'failed');
        }
    }

    protected function upsertStorePage(ShopifyImportJob $job, $connection, array $page): void
    {
        $storeId = (int) $job->store_id;
        $sid = (string) ($page['id'] ?? '');
        $title = trim((string) ($page['title'] ?? 'Page'));
        $mode = $job->duplicate_mode ?: 'update';
        try {
            $existing = $sid !== '' ? $this->mappedLocal($storeId, 'page', $sid) : null;
            if ($existing && $mode === 'skip') {
                $this->bump($job, 'pages', 'skipped');
                return;
            }
            $row = null;
            if ($existing && $mode !== 'duplicate') {
                $row = Pages::find($existing);
            }
            if (!$row && $sid !== '') {
                // Match by slug within store when map is missing (re-import)
                $handleGuess = self::normalizeHandle($page['handle'] ?? null, $title);
                $q = Pages::query()->where('slug', $handleGuess);
                if (Schema::hasColumn('pages', 'store_id')) {
                    $q->where('store_id', $storeId);
                }
                $row = $q->first();
            }
            if (!$row) {
                $row = new Pages();
                $this->bump($job, 'pages', 'imported');
            } else {
                $this->bump($job, 'pages', 'updated');
            }
            $handle = self::normalizeHandle($page['handle'] ?? null, $title);
            $slug = $this->uniqueTableSlug('pages', $handle, $row->id ?? null);
            if (Schema::hasColumn('pages', 'store_id')) {
                $row->store_id = $storeId;
            }
            $row->name = $title;
            $row->slug = $slug;
            $row->content = (string) ($page['body_html'] ?? '');
            $row->status = !empty($page['is_published']) ? 1 : 0;
            if (Schema::hasColumn('pages', 'seo_title')) {
                $row->seo_title = $title;
            }
            if (Schema::hasColumn('pages', 'seo_description')) {
                $summary = trim(strip_tags((string) ($page['summary'] ?? '')));
                $row->seo_description = $summary !== '' ? Str::limit($summary, 300, '') : null;
            }
            // Clear custom routes so storefront uses permalink + slug
            if (Schema::hasColumn('pages', 'route')) {
                $row->route = null;
            }
            if (Schema::hasColumn('pages', 'menu_type') && empty($row->menu_type)) {
                $row->menu_type = 'footer_information';
            }
            $row->save();
            if ($sid !== '') {
                $this->mappedRemember($storeId, (int) $connection->id, 'page', $sid, (int) $row->id);
            }
            $this->noteBatch($title, $slug, '', !empty($page['is_published']) ? 'published' : 'draft');
        } catch (\Throwable $e) {
            $this->fail($job, 'page', $sid, $title, $this->safe($e->getMessage()));
            $this->bump($job, 'pages', 'failed');
        }
    }

    protected function uniqueTableSlug(string $table, string $preferred, $ignoreId = null): string
    {
        $base = self::normalizeHandle($preferred, 'blog');
        $slug = $base;
        $n = 2;
        while (
            DB::table($table)
                ->where('slug', $slug)
                ->when($ignoreId, function ($q) use ($ignoreId) {
                    $q->where('id', '!=', $ignoreId);
                })
                ->exists()
        ) {
            $slug = $base . '-' . $n;
            $n++;
            if ($n > 50) {
                $slug = $base . '-' . substr(md5($preferred), 0, 6);
                break;
            }
        }
        return $slug;
    }

    protected function fetchReviewsPage($connection, ?string $cursor): array
    {
        return app(ShopifyClient::class)->reviewsPage($connection, $cursor);
    }

    protected function importReviewsPage(ShopifyImportJob $job, $connection, array $cursor): void
    {
        $config = $job->config();
        $types = $config['types'] ?? [];
        if (!in_array('reviews', $types, true) || !Schema::hasTable('rating')) {
            $cursor['stage'] = in_array('orders', $types, true) ? 'orders' : 'done';
            $cursor['page_info'] = null;
            $job->setCursor($cursor);
            $job->save();
            return;
        }

        $source = $cursor['review_source'] ?? 'metaobjects';
        if ($source === 'metaobjects') {
            [$items, $next] = $this->fetchReviewsPage($connection, $cursor['page_info'] ?? null);
            foreach ($items as $review) {
                $this->upsertReview($job, $connection, $review);
            }
            if ($next) {
                $cursor['page_info'] = $next;
                $job->setCursor($cursor);
                $job->save();
                return;
            }
            if (in_array('products', $types, true)) {
                $cursor['stage'] = in_array('orders', $types, true) ? 'orders' : 'done';
                $cursor['review_source'] = null;
                $cursor['page_info'] = null;
                $job->setCursor($cursor);
                $job->save();
                return;
            }
            $cursor['review_source'] = 'judgeme';
            $cursor['review_offset'] = 0;
            $cursor['page_info'] = null;
            $job->setCursor($cursor);
            $job->save();
            return;
        }

        $gql = app(ShopifyClient::class);
        [$items, $next] = $gql->productsPage($connection, $cursor['page_info'] ?? null, 20);
        foreach ($items as $sp) {
            $sid = (string) ($sp['id'] ?? '');
            if ($sid === '') {
                continue;
            }
            $this->importProductReviews($job, $connection, $gql, $sp, $sid);
            $this->bump($job, 'reviews', 'done');
        }
        if ($next) {
            $cursor['page_info'] = $next;
            $job->setCursor($cursor);
            $job->save();
            return;
        }
        $cursor['stage'] = in_array('orders', $types, true) ? 'orders' : 'done';
        $cursor['review_source'] = null;
        $cursor['review_offset'] = 0;
        $cursor['page_info'] = null;
        $job->setCursor($cursor);
        $job->save();
    }

    protected function upsertProductMeta(int $storeId, int $productId, array $sp): void
    {
        if (!Schema::hasTable('products_to_meta')) {
            return;
        }
        $title = Str::limit(trim((string) ($sp['seo_title'] ?? '')), 255, '');
        $desc = trim((string) ($sp['seo_description'] ?? ''));
        if ($title === '') {
            $title = Str::limit('Buy ' . ($sp['title'] ?? 'Product'), 255, '');
        }
        if ($desc === '') {
            $desc = Str::limit(strip_tags((string) ($sp['body_html'] ?? $sp['title'] ?? '')), 320, '');
        }
        $keywords = Str::limit((string) ($sp['tags'] ?? ''), 5000, '');
        $q = DB::table('products_to_meta')->where('pid', $productId);
        if (Schema::hasColumn('products_to_meta', 'store_id')) {
            $q->where('store_id', $storeId);
        }
        $row = $q->orderByDesc('id')->first();
        $payload = [
            'title' => $title,
            'description' => $desc,
            'keywords' => $keywords,
            'updated_at' => now(),
        ];
        if ($row) {
            DB::table('products_to_meta')->where('id', $row->id)->update($payload);
            return;
        }
        $payload['pid'] = $productId;
        $payload['created_at'] = now();
        if (Schema::hasColumn('products_to_meta', 'store_id')) {
            $payload['store_id'] = $storeId;
        }
        DB::table('products_to_meta')->insert($payload);
    }

    protected function upsertCategoryMeta(int $storeId, int $categoryId, array $col): void
    {
        if (!Schema::hasTable('categories_to_meta')) {
            return;
        }
        $title = Str::limit(trim((string) ($col['seo_title'] ?? $col['title'] ?? '')), 255, '');
        $desc = trim((string) ($col['seo_description'] ?? ''));
        if ($desc === '') {
            $desc = Str::limit(strip_tags((string) ($col['body_html'] ?? $col['title'] ?? '')), 320, '');
        }
        $q = DB::table('categories_to_meta')->where('cid', $categoryId);
        if (Schema::hasColumn('categories_to_meta', 'store_id')) {
            $q->where('store_id', $storeId);
        }
        $row = $q->orderByDesc('id')->first();
        $payload = [
            'title' => $title,
            'description' => $desc,
            'keywords' => '',
            'updated_at' => now(),
        ];
        if ($row) {
            DB::table('categories_to_meta')->where('id', $row->id)->update($payload);
            return;
        }
        $payload['cid'] = $categoryId;
        $payload['created_at'] = now();
        if (Schema::hasColumn('categories_to_meta', 'store_id')) {
            $payload['store_id'] = $storeId;
        }
        DB::table('categories_to_meta')->insert($payload);
    }

    protected function importProductReviews(ShopifyImportJob $job, $connection, ShopifyClient $gql, array $sp, string $productSid): void
    {
        $reviews = $gql->resolveProductReviews($connection, $sp);
        $seen = [];
        foreach ($reviews as $review) {
            $review['product_id'] = $review['product_id'] ?? $productSid;
            $rid = (string) ($review['id'] ?? '');
            if ($rid !== '' && isset($seen[$rid])) {
                continue;
            }
            if ($rid !== '') {
                $seen[$rid] = true;
            }
            $this->upsertReview($job, $connection, $review);
        }
    }

    protected function upsertReview(ShopifyImportJob $job, $connection, array $review): void
    {
        if (!Schema::hasTable('rating')) {
            return;
        }
        $storeId = (int) $job->store_id;
        $sid = (string) ($review['id'] ?? '');
        $productSid = (string) ($review['product_id'] ?? '');
        $localPid = $productSid !== '' ? $this->mappedLocal($storeId, 'product', $productSid) : null;
        if (!$localPid) {
            $this->bump($job, 'reviews', 'skipped');
            return;
        }
        $existing = $sid !== '' ? $this->mappedLocal($storeId, 'review', $sid) : null;
        $row = null;
        if ($existing) {
            $row = Rating::withoutStore()->where('store_id', $storeId)->where('id', $existing)->first();
        }
        if (!$row) {
            $row = new Rating();
            $row->store_id = $storeId;
            $this->bump($job, 'reviews', 'imported');
        } else {
            $this->bump($job, 'reviews', 'updated');
        }
        $row->pid = $localPid;
        $row->name = Str::limit((string) ($review['author'] ?? 'Customer'), 255, '');
        $row->email = Str::limit((string) ($review['email'] ?? ''), 255, '');
        $row->review = (string) ($review['body'] ?? '');
        $row->rate = max(1, min(5, (int) ($review['rating'] ?? 5)));
        $row->status = !empty($review['published']) ? 1 : 0;
        $row->is_read = 1;
        if (!$row->exists && !empty($review['submitted_at'])) {
            try {
                $row->created_at = \Carbon\Carbon::parse($review['submitted_at']);
            } catch (\Throwable $e) {
            }
        }
        $row->save();
        if ($sid !== '') {
            $this->mappedRemember($storeId, (int) $connection->id, 'review', $sid, (int) $row->id);
        }
    }

    protected function finish(ShopifyImportJob $job, $connection): void
    {
        $job->status = 'completed';
        $job->finished_at = now();
        $job->setCursor(['stage' => 'done']);
        $job->save();
        $connection->last_synced_at = now();
        $connection->save();
    }

    public static function normalizeHandle(?string $handle, string $fallbackName = 'product'): string
    {
        $raw = strtolower(trim((string) $handle, "/ \t\n\r"));
        if ($raw !== '' && preg_match('/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/', $raw)) {
            return $raw;
        }
        if ($raw !== '') {
            $slug = Str::slug($raw);
            if ($slug !== '') {
                return $slug;
            }
        }
        return Str::slug($fallbackName) ?: 'product';
    }

    protected function uniqueStoreSlug(string $table, int $storeId, string $preferred, $ignoreId = null): string
    {
        $base = self::normalizeHandle($preferred, 'item');
        $slug = $base;
        $n = 2;
        while (
            DB::table($table)
                ->where('store_id', $storeId)
                ->where('slug', $slug)
                ->when($ignoreId, function ($q) use ($ignoreId) {
                    $q->where('id', '!=', $ignoreId);
                })
                ->exists()
        ) {
            $slug = $base . '-' . $n;
            $n++;
            if ($n > 50) {
                $slug = $base . '-' . substr(md5($preferred . $storeId), 0, 6);
                break;
            }
        }
        return $slug;
    }

    protected function productStatuses(array $opt): array
    {
        $out = [];
        if (!empty($opt['active'])) {
            $out[] = 'active';
        }
        if (!empty($opt['draft'])) {
            $out[] = 'draft';
        }
        if (!empty($opt['archived'])) {
            $out[] = 'archived';
        }
        return $out ?: ['active'];
    }

    protected function noteBatch(string $title, string $sku, string $price, string $status): void
    {
        $this->lastBatch[] = [
            'title' => $title,
            'sku' => $sku,
            'price' => $price,
            'status' => $status,
        ];
    }

    protected function bump(ShopifyImportJob $job, string $group, string $key, int $by = 1): void
    {
        $counts = $job->counts();
        if (!isset($counts[$group][$key])) {
            $counts[$group][$key] = 0;
        }
        $counts[$group][$key] += $by;
        $job->setCounts($counts);
        $job->save();
    }

    protected function fail(ShopifyImportJob $job, string $type, $shopifyId, string $name, string $message): void
    {
        ShopifyImportError::create([
            'store_id' => $job->store_id,
            'job_id' => $job->id,
            'resource_type' => $type,
            'shopify_id' => $shopifyId ? (string) $shopifyId : null,
            'item_name' => Str::limit($name, 180),
            'message' => Str::limit($this->safe($message), 1000),
            'retry_status' => 'pending',
        ]);
    }

    protected function safe(string $message): string
    {
        $message = preg_replace('/shpat_[a-zA-Z0-9]+|shpss_[a-zA-Z0-9]+|ck_[A-Za-z0-9]+|cs_[A-Za-z0-9]+/', '[redacted]', $message);
        return preg_replace('/[A-Za-z0-9]{40,}/', '[redacted]', $message);
    }

    protected function isAuthError(\Throwable $e): bool
    {
        return str_contains(strtolower($e->getMessage()), 'no longer valid');
    }
}
