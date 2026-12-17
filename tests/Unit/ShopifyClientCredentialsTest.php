<?php

namespace Tests\Unit;

use App\Services\Shopify\ShopifyAdminClient;
use App\Services\Shopify\ShopifyAuthService;
use App\Services\Shopify\ShopifyClient;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class ShopifyClientCredentialsTest extends TestCase
{
    public function test_normalizes_allowed_shop_urls()
    {
        $this->assertSame('zenmart.myshopify.com', ShopifyAdminClient::normalizeShop('zenmart.myshopify.com'));
        $this->assertSame('zenmart.myshopify.com', ShopifyAdminClient::normalizeShop('https://zenmart.myshopify.com'));
        $this->assertSame('zenmart.myshopify.com', ShopifyAdminClient::normalizeShop('https://zenmart.myshopify.com/'));
        $this->assertSame('zenmart.myshopify.com', ShopifyAdminClient::normalizeShop('www.zenmart.myshopify.com'));
        $this->assertSame('zenmart.myshopify.com', ShopifyAdminClient::normalizeShop('zenmart'));
    }

    public function test_rejects_invalid_shop_urls()
    {
        $bad = ['https://evil.example.com', 'localhost', 'http://127.0.0.1', 'javascript:alert(1)', '10.0.0.8'];
        foreach ($bad as $url) {
            try {
                ShopifyAdminClient::normalizeShop($url);
                $this->fail('Accepted invalid shop: ' . $url);
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('valid Shopify store URL', $e->getMessage());
            }
        }
    }

    public function test_request_token_success()
    {
        Http::fake([
            'https://zenmart.myshopify.com/admin/oauth/access_token' => Http::response([
                'access_token' => 'tok_test_value',
                'scope' => 'read_products',
                'expires_in' => 86399,
            ], 200),
        ]);
        $auth = new ShopifyAuthService();
        $out = $auth->requestToken('zenmart.myshopify.com', 'cid', 'csecret');
        $this->assertSame('tok_test_value', $out['access_token']);
        $this->assertSame('read_products', $out['scope']);
        $this->assertSame(86399, $out['expires_in']);
    }

    public function test_request_token_shop_not_permitted()
    {
        Http::fake([
            '*' => Http::response(['error' => 'shop_not_permitted'], 403),
        ]);
        $this->expectExceptionMessage('same Shopify organization');
        (new ShopifyAuthService())->requestToken('zenmart.myshopify.com', 'cid', 'csecret');
    }

    public function test_request_token_failure_is_generic()
    {
        Http::fake([
            '*' => Http::response(['error' => 'invalid_client', 'error_description' => 'bad secret xyz'], 401),
        ]);
        $this->expectExceptionMessage('Unable to authenticate with Shopify');
        (new ShopifyAuthService())->requestToken('zenmart.myshopify.com', 'cid', 'csecret');
    }

    public function test_extracts_shopify_seo_and_review_json()
    {
        $seo = ShopifyClient::extractSeo([
            'seo' => ['title' => 'Buy Virilo Max', 'description' => 'SEO desc'],
            'metafields' => ['nodes' => []],
        ]);
        $this->assertSame('Buy Virilo Max', $seo['seo_title']);
        $this->assertSame('SEO desc', $seo['seo_description']);

        $reviews = ShopifyClient::extractReviews([
            'id' => 'gid://shopify/Product/9628092727581',
            'metafields' => ['nodes' => [[
                'namespace' => 'reviews',
                'key' => 'items',
                'value' => json_encode([[
                    'id' => 11,
                    'author' => 'ATiF NAWAZ',
                    'body' => 'I am Satisfied',
                    'rating' => ['value' => '5.0'],
                ]]),
            ]]],
        ]);
        $this->assertCount(1, $reviews);
        $this->assertSame('ATiF NAWAZ', $reviews[0]['author']);
        $this->assertSame(5, $reviews[0]['rating']);
        $this->assertSame('9628092727581', $reviews[0]['product_id']);
    }

    public function test_parses_judgeme_widget_html_reviews()
    {
        $html = <<<'HTML'
<div class='jdgm-rev-widg' data-number-of-reviews='2'>
<div class='jdgm-rev jdgm-divider-top' data-review-id='abc-1'>
<span class='jdgm-rev__rating' data-score='5'></span>
<span class='jdgm-rev__author'>Jameel</span>
<b class='jdgm-rev__title'>Nice</b>
<div class='jdgm-rev__body'><p>nice personal drops</p></div>
</div>
<div class='jdgm-rev jdgm-divider-top' data-review-id='abc-2'>
<span class='jdgm-rev__rating' data-score='4'></span>
<span class='jdgm-rev__author'>Asif</span>
<div class='jdgm-rev__body'><p>Works great</p></div>
</div>
</div>
HTML;
        $fromHtml = ShopifyClient::parseJudgeMeHtml($html, 'gid://shopify/Product/9956472160541');
        $this->assertCount(2, $fromHtml);
        $this->assertSame('Jameel', $fromHtml[0]['author']);
        $this->assertSame(5, $fromHtml[0]['rating']);
        $this->assertSame('9956472160541', $fromHtml[0]['product_id']);
        $this->assertStringContainsString('nice personal drops', $fromHtml[0]['body']);

        $extracted = ShopifyClient::extractReviews([
            'id' => 'gid://shopify/Product/9956472160541',
            'metafields' => ['nodes' => [
                ['namespace' => 'judgeme', 'key' => 'widget', 'value' => $html],
                ['namespace' => 'reviews', 'key' => 'rating_count', 'value' => '18'],
            ]],
        ]);
        $this->assertCount(2, $extracted);
        $this->assertSame(18, ShopifyClient::extractReviewCount([
            'metafields' => ['nodes' => [
                ['namespace' => 'reviews', 'key' => 'rating_count', 'value' => '18'],
                ['namespace' => 'judgeme', 'key' => 'badge', 'value' => "data-number-of-reviews='18'"],
            ]],
        ]));
    }
}
