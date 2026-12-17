<?php

namespace App\Services\Shopify;

use App\Models\ShopifyConnection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ShopifyClient
{
    public function shop(ShopifyConnection $connection): array
    {
        $data = $this->graphql($connection, 'query { shop { id name myshopifyDomain } }');
        $shop = $data['shop'] ?? [];
        return [
            'id' => self::numericId($shop['id'] ?? null),
            'name' => $shop['name'] ?? null,
            'myshopifyDomain' => $shop['myshopifyDomain'] ?? $connection->shop_domain,
        ];
    }

    public function productsCount(ShopifyConnection $connection): int
    {
        try {
            $data = $this->graphql($connection, 'query { productsCount { count } }');
            return (int) ($data['productsCount']['count'] ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * @return array{0: array<int,array>, 1: ?string}
     */
    public function productsPage(ShopifyConnection $connection, ?string $cursor = null, int $first = 50): array
    {
        $first = max(1, min(50, $first));
        $query = <<<'GQL'
query ImportProducts($cursor: String, $first: Int!) {
  products(first: $first, after: $cursor) {
    pageInfo { hasNextPage endCursor }
    nodes {
      id
      title
      handle
      descriptionHtml
      vendor
      productType
      tags
      status
      createdAt
      updatedAt
      publishedAt
      seo { title description }
      metafields(first: 40) {
        nodes { namespace key value type }
      }
      options { id name values }
      variants(first: 100) {
        nodes {
          id
          title
          sku
          barcode
          price
          compareAtPrice
          inventoryQuantity
          selectedOptions { name value }
        }
      }
      media(first: 50) {
        nodes {
          ... on MediaImage {
            id
            image { url altText width height }
          }
        }
      }
      collections(first: 50) {
        nodes { id title handle }
      }
    }
  }
}
GQL;
        $data = $this->graphql($connection, $query, ['cursor' => $cursor, 'first' => $first]);
        $conn = $data['products'] ?? [];
        $items = [];
        foreach ($conn['nodes'] ?? [] as $node) {
            $items[] = $this->toRestProduct($node);
        }
        $next = !empty($conn['pageInfo']['hasNextPage']) ? ($conn['pageInfo']['endCursor'] ?? null) : null;
        return [$items, $next];
    }

    /**
     * @return array{0: array<int,array>, 1: ?string}
     */
    public function collectionsPage(ShopifyConnection $connection, ?string $cursor = null): array
    {
        $query = <<<'GQL'
query ImportCollections($cursor: String) {
  collections(first: 50, after: $cursor) {
    pageInfo { hasNextPage endCursor }
    nodes { id title handle descriptionHtml seo { title description } image { url } }
  }
}
GQL;
        $data = $this->graphql($connection, $query, ['cursor' => $cursor]);
        $conn = $data['collections'] ?? [];
        $items = [];
        foreach ($conn['nodes'] ?? [] as $node) {
            $items[] = [
                'id' => self::numericId($node['id'] ?? null),
                'title' => $node['title'] ?? 'Collection',
                'handle' => $node['handle'] ?? null,
                'body_html' => $node['descriptionHtml'] ?? '',
                'seo_title' => trim((string) ($node['seo']['title'] ?? '')),
                'seo_description' => trim((string) ($node['seo']['description'] ?? '')),
                'image' => !empty($node['image']['url']) ? ['src' => $node['image']['url']] : null,
            ];
        }
        $next = !empty($conn['pageInfo']['hasNextPage']) ? ($conn['pageInfo']['endCursor'] ?? null) : null;
        return [$items, $next];
    }

    /**
     * @return array{blogs: array<int,array>, article_count: int}
     */
    public function blogsSummary(ShopifyConnection $connection): array
    {
        $query = <<<'GQL'
query ImportBlogsSummary {
  blogs(first: 50) {
    nodes {
      id
      title
      handle
      articlesCount { count }
    }
  }
}
GQL;
        try {
            $data = $this->graphql($connection, $query);
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            Log::info('Shopify blogs summary skipped', ['shop' => $connection->shop_domain, 'error' => $msg]);
            if (stripos($msg, 'access denied') !== false || stripos($msg, 'read_content') !== false) {
                throw new RuntimeException(
                    'Shopify blog access denied. Add the read_content Admin API scope to your Shopify app, release the version, then reconnect Shopify in Import data.'
                );
            }
            return ['blogs' => [], 'article_count' => 0];
        }
        $blogs = [];
        $articleCount = 0;
        foreach ($data['blogs']['nodes'] ?? [] as $node) {
            $blogs[] = [
                'id' => self::numericId($node['id'] ?? null),
                'title' => $node['title'] ?? 'Blog',
                'handle' => $node['handle'] ?? null,
                'articles_count' => (int) ($node['articlesCount']['count'] ?? 0),
            ];
            $articleCount += (int) ($node['articlesCount']['count'] ?? 0);
        }
        return ['blogs' => $blogs, 'article_count' => $articleCount];
    }

    /**
     * @return array{0: array<int,array>, 1: ?string}
     */
    public function blogsPage(ShopifyConnection $connection, ?string $cursor = null): array
    {
        $query = <<<'GQL'
query ImportBlogs($cursor: String) {
  blogs(first: 50, after: $cursor) {
    pageInfo { hasNextPage endCursor }
    nodes {
      id
      title
      handle
    }
  }
}
GQL;
        try {
            $data = $this->graphql($connection, $query, ['cursor' => $cursor]);
        } catch (\Throwable $e) {
            Log::info('Shopify blogs page skipped', ['shop' => $connection->shop_domain]);
            return [[], null];
        }
        $conn = $data['blogs'] ?? [];
        $items = [];
        foreach ($conn['nodes'] ?? [] as $node) {
            $items[] = [
                'id' => self::numericId($node['id'] ?? null),
                'title' => $node['title'] ?? 'Blog',
                'handle' => $node['handle'] ?? null,
                'seo_title' => '',
                'seo_description' => '',
            ];
        }
        $next = !empty($conn['pageInfo']['hasNextPage']) ? ($conn['pageInfo']['endCursor'] ?? null) : null;
        return [$items, $next];
    }

    /**
     * Online Store content pages (About, policies, etc.). Needs read_content / read_online_store_pages.
     *
     * @return array{0: array<int,array>, 1: ?string}
     */
    public function pagesPage(ShopifyConnection $connection, ?string $cursor = null, int $first = 50): array
    {
        $first = max(1, min(50, $first));
        $query = <<<'GQL'
query ImportPages($cursor: String, $first: Int!) {
  pages(first: $first, after: $cursor) {
    pageInfo { hasNextPage endCursor }
    nodes {
      id
      title
      handle
      body
      bodySummary
      isPublished
      publishedAt
      createdAt
      updatedAt
    }
  }
}
GQL;
        try {
            $data = $this->graphql($connection, $query, ['cursor' => $cursor, 'first' => $first]);
        } catch (\Throwable $e) {
            Log::info('Shopify pages import skipped', ['shop' => $connection->shop_domain, 'error' => $e->getMessage()]);
            return [[], null];
        }
        $conn = $data['pages'] ?? [];
        $items = [];
        foreach ($conn['nodes'] ?? [] as $node) {
            $items[] = [
                'id' => self::numericId($node['id'] ?? null),
                'title' => $node['title'] ?? 'Page',
                'handle' => $node['handle'] ?? null,
                'body_html' => $node['body'] ?? '',
                'summary' => $node['bodySummary'] ?? '',
                'is_published' => !empty($node['isPublished']),
                'published_at' => $node['publishedAt'] ?? null,
                'created_at' => $node['createdAt'] ?? null,
                'updated_at' => $node['updatedAt'] ?? null,
            ];
        }
        $next = !empty($conn['pageInfo']['hasNextPage']) ? ($conn['pageInfo']['endCursor'] ?? null) : null;
        return [$items, $next];
    }

    public function pagesCount(ShopifyConnection $connection): int
    {
        try {
            $data = $this->graphql($connection, 'query { pagesCount { count } }');
            return (int) ($data['pagesCount']['count'] ?? 0);
        } catch (\Throwable $e) {
            try {
                [$items] = $this->pagesPage($connection, null, 50);
                return count($items);
            } catch (\Throwable $e2) {
                return 0;
            }
        }
    }

    /**
     * @return array{0: array<int,array>, 1: ?string}
     */
    public function articlesPage(ShopifyConnection $connection, ?string $cursor = null, int $first = 25): array
    {
        $first = max(1, min(50, $first));
        $query = <<<'GQL'
query ImportArticles($cursor: String, $first: Int!) {
  articles(first: $first, after: $cursor, sortKey: UPDATED_AT) {
    pageInfo { hasNextPage endCursor }
    nodes {
      id
      title
      handle
      body
      summary
      isPublished
      publishedAt
      createdAt
      updatedAt
      tags
      author { name }
      image { url altText }
      blog { id title handle }
    }
  }
}
GQL;
        try {
            $data = $this->graphql($connection, $query, ['cursor' => $cursor, 'first' => $first]);
        } catch (\Throwable $e) {
            Log::info('Shopify articles page skipped', ['shop' => $connection->shop_domain]);
            return [[], null];
        }
        $conn = $data['articles'] ?? [];
        $items = [];
        foreach ($conn['nodes'] ?? [] as $node) {
            $blog = $node['blog'] ?? [];
            $items[] = [
                'id' => self::numericId($node['id'] ?? null),
                'title' => $node['title'] ?? 'Article',
                'handle' => $node['handle'] ?? null,
                'body_html' => $node['body'] ?? '',
                'summary' => $node['summary'] ?? '',
                'is_published' => !empty($node['isPublished']),
                'published_at' => $node['publishedAt'] ?? null,
                'created_at' => $node['createdAt'] ?? null,
                'updated_at' => $node['updatedAt'] ?? null,
                'tags' => $node['tags'] ?? [],
                'author' => trim((string) ($node['author']['name'] ?? '')),
                'image' => !empty($node['image']['url']) ? ['src' => $node['image']['url'], 'alt' => $node['image']['altText'] ?? ''] : null,
                'blog_id' => self::numericId($blog['id'] ?? null),
                'blog_title' => $blog['title'] ?? null,
                'blog_handle' => $blog['handle'] ?? null,
                'seo_title' => '',
                'seo_description' => '',
            ];
        }
        $next = !empty($conn['pageInfo']['hasNextPage']) ? ($conn['pageInfo']['endCursor'] ?? null) : null;
        return [$items, $next];
    }

    /**
     * Native / syndicated Shopify product reviews. Missing scope returns an empty page.
     *
     * @return array{0: array<int,array>, 1: ?string}
     */
    public function reviewsPage(ShopifyConnection $connection, ?string $cursor = null): array
    {
        $query = <<<'GQL'
query ImportReviews($cursor: String) {
  metaobjects(type: "shopify--product-review", first: 50, after: $cursor) {
    pageInfo { hasNextPage endCursor }
    nodes {
      id
      handle
      fields { key value }
    }
  }
}
GQL;
        try {
            $data = $this->graphql($connection, $query, ['cursor' => $cursor]);
        } catch (\Throwable $e) {
            Log::info('Shopify review metaobjects skipped', ['shop' => $connection->shop_domain]);
            return [[], null];
        }
        $conn = $data['metaobjects'] ?? [];
        $items = [];
        foreach ($conn['nodes'] ?? [] as $node) {
            $review = self::reviewFromMetaobject($node);
            if ($review) {
                $items[] = $review;
            }
        }
        $next = !empty($conn['pageInfo']['hasNextPage']) ? ($conn['pageInfo']['endCursor'] ?? null) : null;
        return [$items, $next];
    }

    public static function reviewFromMetaobject(array $node): ?array
    {
        $fields = [];
        foreach ($node['fields'] ?? [] as $field) {
            if (!empty($field['key'])) {
                $fields[$field['key']] = $field['value'] ?? '';
            }
        }
        $productId = self::numericId($fields['product'] ?? '');
        $body = trim((string) ($fields['body'] ?? $fields['title'] ?? ''));
        if ($productId === '' && $body === '') {
            return null;
        }
        $ratingRaw = $fields['rating'] ?? '5';
        $decoded = is_string($ratingRaw) ? json_decode($ratingRaw, true) : $ratingRaw;
        $rating = is_array($decoded) ? ($decoded['value'] ?? 5) : $ratingRaw;
        return [
            'id' => self::numericId($node['id'] ?? ($node['handle'] ?? '')),
            'product_id' => $productId,
            'author' => trim((string) ($fields['author_display_name'] ?? 'Customer')),
            'email' => '',
            'body' => $body,
            'rating' => max(1, min(5, (int) round((float) $rating))),
            'published' => trim((string) ($fields['published_at'] ?? '')) !== '',
            'submitted_at' => $fields['submitted_at'] ?? null,
        ];
    }

    public static function extractSeo(array $node): array
    {
        $title = trim((string) ($node['seo']['title'] ?? ''));
        $desc = trim((string) ($node['seo']['description'] ?? ''));
        foreach ($node['metafields']['nodes'] ?? [] as $mf) {
            $key = (string) ($mf['key'] ?? '');
            $val = trim((string) ($mf['value'] ?? ''));
            if ($val === '') {
                continue;
            }
            if ($title === '' && in_array($key, ['title_tag', 'title'], true)) {
                $title = $val;
            }
            if ($desc === '' && in_array($key, ['description_tag', 'description', 'metadesc'], true)) {
                $desc = $val;
            }
        }
        return ['seo_title' => $title, 'seo_description' => $desc];
    }

    public static function extractReviews(array $node): array
    {
        $productId = self::numericId($node['id'] ?? '');
        $byId = [];
        foreach ($node['metafields']['nodes'] ?? [] as $mf) {
            $val = (string) ($mf['value'] ?? '');
            if ($val === '') {
                continue;
            }
            foreach (self::reviewsFromMetafieldValue($val, $productId) as $review) {
                $key = (string) ($review['id'] !== '' ? $review['id'] : md5($review['author'] . $review['body']));
                $byId[$key] = $review;
            }
        }
        return array_values($byId);
    }

    public static function extractReviewCount(array $node): int
    {
        $max = 0;
        foreach ($node['metafields']['nodes'] ?? [] as $mf) {
            $ns = (string) ($mf['namespace'] ?? '');
            $key = (string) ($mf['key'] ?? '');
            $val = (string) ($mf['value'] ?? '');
            if ($ns === 'reviews' && in_array($key, ['rating_count', 'count'], true) && is_numeric($val)) {
                $max = max($max, (int) $val);
            }
            if (preg_match('/data-number-of-reviews=[\'"](\d+)/', $val, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        return $max;
    }

    /**
     * @return array<int, array<string,mixed>>
     */
    public static function parseJudgeMeHtml(string $html, string $productId = ''): array
    {
        if ($html === '' || stripos($html, 'jdgm-rev') === false) {
            return [];
        }
        $productId = self::numericId($productId);
        $chunks = preg_split("/class=['\"]jdgm-rev[\s'\"]/", $html) ?: [];
        array_shift($chunks);
        $out = [];
        foreach ($chunks as $chunk) {
            if (!preg_match("/data-review-id=['\"]([^'\"]+)/", $chunk, $idMatch) && stripos($chunk, 'jdgm-rev__author') === false) {
                continue;
            }
            $rid = $idMatch[1] ?? '';
            $author = self::matchHtmlText($chunk, 'jdgm-rev__author') ?: 'Customer';
            $title = self::matchHtmlText($chunk, 'jdgm-rev__title');
            $body = self::matchHtmlText($chunk, 'jdgm-rev__body');
            if ($title !== '' && $body !== '' && stripos($body, $title) === false) {
                $body = $title . '. ' . $body;
            } elseif ($body === '') {
                $body = $title;
            }
            if (trim($body) === '' && $author === 'Customer') {
                continue;
            }
            $score = 5;
            if (preg_match("/data-score=['\"](\d+)/", $chunk, $scoreMatch)) {
                $score = (int) $scoreMatch[1];
            }
            $submitted = null;
            if (preg_match("/data-content=['\"]([^'\"]+)/", $chunk, $timeMatch)) {
                $submitted = $timeMatch[1];
            }
            $rid = $rid !== '' ? $rid : md5($author . $body);
            $out[] = [
                'id' => (string) $rid,
                'product_id' => $productId,
                'author' => $author,
                'email' => '',
                'body' => $body,
                'rating' => max(1, min(5, $score)),
                'published' => true,
                'submitted_at' => $submitted,
            ];
        }
        return $out;
    }

    /**
     * Public Judge.me widget feed used on the Shopify storefront.
     *
     * @return array<int, array<string,mixed>>
     */
    public function fetchJudgeMeReviews(ShopifyConnection $connection, string $productId, int $expected = 0): array
    {
        $productId = self::numericId($productId);
        if ($productId === '' || !$connection->shop_domain) {
            return [];
        }
        $shop = $connection->shop_domain;
        $byId = [];
        $page = 1;
        $total = max(0, $expected);
        do {
            $payload = $this->judgeMeWidgetPage($shop, $productId, $page);
            if ($payload === null) {
                break;
            }
            $total = max($total, (int) ($payload['total_count'] ?? 0));
            foreach (self::parseJudgeMeHtml((string) ($payload['html'] ?? ''), $productId) as $review) {
                $byId[$review['id']] = $review;
            }
            if ($total <= 0 || count($byId) >= $total || $page >= 20) {
                break;
            }
            $page++;
            usleep(100000);
        } while (true);
        return array_values($byId);
    }

    /**
     * Metafield reviews + full Judge.me widget scrape for one Shopify product.
     *
     * @return array<int, array<string,mixed>>
     */
    public function resolveProductReviews(ShopifyConnection $connection, array $sp): array
    {
        $sid = (string) ($sp['id'] ?? '');
        if ($sid === '') {
            return [];
        }
        $fromMeta = $sp['reviews'] ?? [];
        $expected = max((int) ($sp['review_count'] ?? 0), count($fromMeta));
        $fetched = $this->fetchJudgeMeReviews($connection, $sid, $expected);
        if ($fetched) {
            return $fetched;
        }
        return $fromMeta;
    }

    /**
     * @return array<int, array<string,mixed>>
     */
    protected static function reviewsFromMetafieldValue(string $val, string $productId): array
    {
        $out = [];
        $decoded = json_decode($val, true);
        if (is_array($decoded) && !isset($decoded['scale_min'])) {
            $items = isset($decoded[0]) && is_array($decoded[0]) ? $decoded : [$decoded];
            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $body = (string) ($item['body'] ?? $item['content'] ?? $item['review'] ?? $item['comment'] ?? '');
                $author = (string) ($item['author'] ?? $item['reviewer'] ?? $item['name'] ?? $item['author_display_name'] ?? '');
                if (trim($body) === '' && trim($author) === '') {
                    continue;
                }
                $rating = $item['rating'] ?? $item['score'] ?? $item['star'] ?? 5;
                if (is_array($rating)) {
                    $rating = $rating['value'] ?? 5;
                }
                $out[] = [
                    'id' => (string) ($item['id'] ?? md5($author . $body)),
                    'product_id' => $productId,
                    'author' => $author !== '' ? $author : 'Customer',
                    'email' => (string) ($item['email'] ?? ''),
                    'body' => $body,
                    'rating' => max(1, min(5, (int) round((float) $rating))),
                    'published' => ($item['published'] ?? true) !== false,
                    'submitted_at' => $item['created_at'] ?? $item['submitted_at'] ?? null,
                ];
            }
        }
        if (stripos($val, 'jdgm-rev') !== false) {
            $out = array_merge($out, self::parseJudgeMeHtml($val, $productId));
        }
        return $out;
    }

    protected static function matchHtmlText(string $html, string $class): string
    {
        if (!preg_match('/class=[\'"]' . preg_quote($class, '/') . '[\'"][^>]*>(.*?)<\/(?:span|b|div|p)>/is', $html, $m)) {
            return '';
        }
        return trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    protected function judgeMeWidgetPage(string $shopDomain, string $productId, int $page): ?array
    {
        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'User-Agent' => 'ShopUS-Importer/1.0',
            ])->timeout(25)->get('https://api.judge.me/reviews/reviews_for_widget', [
                'url' => $shopDomain,
                'shop_domain' => $shopDomain,
                'platform' => 'shopify',
                'page' => $page,
                'per_page' => 50,
                'product_id' => $productId,
            ]);
        } catch (\Throwable $e) {
            Log::info('Judge.me reviews fetch skipped', ['product' => $productId]);
            return null;
        }
        if (!$response->successful()) {
            return null;
        }
        $json = $response->json();
        return is_array($json) ? $json : null;
    }

    public function graphql(ShopifyConnection $connection, string $query, array $variables = [], int $attempt = 0): array
    {
        $token = app(ShopifyAuthService::class)->getAccessToken($connection);
        $version = (string) config('shopify.api_version', '2026-07');
        $url = 'https://' . $connection->shop_domain . '/admin/api/' . $version . '/graphql.json';
        $payload = ['query' => $query];
        if ($variables) {
            $payload['variables'] = $variables;
        }

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'X-Shopify-Access-Token' => $token,
                'Accept' => 'application/json',
            ])->timeout(45)->post($url, $payload);
        } catch (\Throwable $e) {
            throw new RuntimeException('Could not reach Shopify. Please try again.');
        }

        $status = $response->status();
        if ($status === 401 || $status === 403) {
            throw new RuntimeException('Shopify connection is no longer valid. Reconnect your store.');
        }
        if ($status === 429 && $attempt < 5) {
            sleep(min(8, 1 + $attempt * 2));
            return $this->graphql($connection, $query, $variables, $attempt + 1);
        }
        if ($status >= 500 && $attempt < 4) {
            sleep((int) pow(2, $attempt));
            return $this->graphql($connection, $query, $variables, $attempt + 1);
        }
        if (!$response->successful()) {
            throw new RuntimeException('Shopify API error (' . $status . ')');
        }

        $json = $response->json();
        if (!is_array($json)) {
            $json = [];
        }
        if (!empty($json['errors'])) {
            $first = $json['errors'][0] ?? [];
            $msg = is_array($first) ? (string) ($first['message'] ?? 'Shopify GraphQL error') : 'Shopify GraphQL error';
            $code = $first['extensions']['code'] ?? '';
            if (stripos((string) $code, 'THROTTLED') !== false && $attempt < 5) {
                sleep(min(8, 2 + $attempt));
                return $this->graphql($connection, $query, $variables, $attempt + 1);
            }
            Log::warning('Shopify GraphQL error', ['shop' => $connection->shop_domain, 'code' => $code]);
            throw new RuntimeException($this->safe($msg));
        }

        $throttle = $json['extensions']['cost']['throttleStatus'] ?? [];
        if (isset($throttle['currentlyAvailable'], $throttle['restoreRate']) && (int) $throttle['currentlyAvailable'] < 50) {
            usleep(400000);
        }

        return $json['data'] ?? [];
    }

    public static function numericId($gid): string
    {
        $gid = (string) $gid;
        if ($gid === '') {
            return '';
        }
        if (preg_match('#/(\d+)$#', $gid, $m)) {
            return $m[1];
        }
        return $gid;
    }

    protected function toRestProduct(array $node): array
    {
        $variants = [];
        foreach ($node['variants']['nodes'] ?? [] as $v) {
            $variants[] = [
                'id' => self::numericId($v['id'] ?? null),
                'title' => $v['title'] ?? 'Default',
                'sku' => $v['sku'] ?? null,
                'barcode' => $v['barcode'] ?? null,
                'price' => $v['price'] ?? 0,
                'compare_at_price' => $v['compareAtPrice'] ?? null,
                'inventory_quantity' => (int) ($v['inventoryQuantity'] ?? 0),
            ];
        }
        $images = [];
        foreach ($node['media']['nodes'] ?? [] as $media) {
            if (empty($media['image']['url'])) {
                continue;
            }
            $images[] = [
                'id' => self::numericId($media['id'] ?? null),
                'src' => $media['image']['url'],
                'alt' => $media['image']['altText'] ?? null,
            ];
        }
        $options = [];
        foreach ($node['options'] ?? [] as $opt) {
            $options[] = [
                'id' => self::numericId($opt['id'] ?? null),
                'name' => $opt['name'] ?? 'Option',
                'values' => $opt['values'] ?? [],
            ];
        }
        $collectionIds = [];
        foreach ($node['collections']['nodes'] ?? [] as $col) {
            $collectionIds[] = self::numericId($col['id'] ?? null);
        }
        $status = strtolower((string) ($node['status'] ?? 'active'));
        $seo = self::extractSeo($node);
        return [
            'id' => self::numericId($node['id'] ?? null),
            'title' => $node['title'] ?? 'Untitled',
            'handle' => $node['handle'] ?? null,
            'body_html' => $node['descriptionHtml'] ?? '',
            'vendor' => $node['vendor'] ?? '',
            'product_type' => $node['productType'] ?? '',
            'tags' => is_array($node['tags'] ?? null) ? implode(', ', $node['tags']) : (string) ($node['tags'] ?? ''),
            'status' => $status,
            'seo_title' => $seo['seo_title'],
            'seo_description' => $seo['seo_description'],
            'reviews' => self::extractReviews($node),
            'review_count' => self::extractReviewCount($node),
            'variants' => $variants,
            'images' => $images,
            'options' => $options,
            'collection_ids' => $collectionIds,
        ];
    }

    protected function safe(string $message): string
    {
        return preg_replace('/shpat_[a-zA-Z0-9]+|shpss_[a-zA-Z0-9]+|shpca_[a-zA-Z0-9]+/', '[redacted]', $message);
    }
}
