<?php

namespace Tests\Unit;

use App\Support\ProductUrl;
use Tests\TestCase;

class ProductUrlTest extends TestCase
{
    protected function tearDown(): void
    {
        ProductUrl::clearCache();
        parent::tearDown();
    }

    public function test_normalize_accepts_allowed_prefixes(): void
    {
        $this->assertSame('product', ProductUrl::normalize('product'));
        $this->assertSame('products', ProductUrl::normalize('products'));
        $this->assertSame('products', ProductUrl::normalize(' PRODUCTS '));
    }

    public function test_normalize_rejects_invalid_values(): void
    {
        $this->assertSame('product', ProductUrl::normalize('shop'));
        $this->assertSame('none', ProductUrl::normalize(''));
        $this->assertSame('product', ProductUrl::normalize('product/extra'));
    }

    public function test_normalize_accepts_none_prefix(): void
    {
        $this->assertSame('none', ProductUrl::normalize('none'));
        $this->assertSame('none', ProductUrl::normalize('direct'));
    }

    public function test_path_for_slug_with_none_prefix(): void
    {
        $this->assertSame('/iphone-15-pro', ProductUrl::pathForSlug('iphone-15-pro', 'none'));
    }

    public function test_path_for_slug_with_product_prefix(): void
    {
        $this->assertSame('/product/iphone-15-pro', ProductUrl::pathForSlug('iphone-15-pro', 'product'));
    }

    public function test_path_for_slug_with_products_prefix(): void
    {
        $this->assertSame('/products/iphone-15-pro', ProductUrl::pathForSlug('iphone-15-pro', 'products'));
    }

    public function test_path_trims_slashes_from_slug(): void
    {
        $this->assertSame('/product/iphone-15-pro', ProductUrl::pathForSlug('/iphone-15-pro/', 'product'));
    }

    public function test_is_product_prefix(): void
    {
        $this->assertTrue(ProductUrl::isProductPrefix('product'));
        $this->assertTrue(ProductUrl::isProductPrefix('products'));
        $this->assertFalse(ProductUrl::isProductPrefix('blog'));
    }

    public function test_product_path_helper_uses_explicit_prefix(): void
    {
        $product = (object) ['slug' => 'iphone-15-pro'];

        $this->assertSame('/product/iphone-15-pro', ProductUrl::pathForSlug($product->slug, 'product'));
        $this->assertSame('/products/iphone-15-pro', ProductUrl::pathForSlug($product->slug, 'products'));
    }
}
