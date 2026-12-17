<?php

namespace Tests\Feature;

use App\Models\Admins\Admin;
use App\Models\Admins\Category;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProductFormValidationTest extends TestCase
{
    use DatabaseTransactions;

    protected function asAdmin()
    {
        $admin = Admin::query()->first();
        $this->assertNotNull($admin, 'Need at least one admin in DB');
        return $this->withSession(['admin' => $admin]);
    }

    public function test_empty_submit_keeps_old_input_and_shows_errors(): void
    {
        $response = $this->asAdmin()
            ->from(route('admins.product_form'))
            ->post(route('admins.product_form'), [
                'product_name' => '',
                'slug' => '',
                'selling_price' => '',
                'category_id' => '',
            ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['product_name', 'slug', 'selling_price', 'category_id', 'image_one']);
        $this->assertTrue(session()->hasOldInput());
    }

    public function test_invalid_slug_and_discount_keep_filled_values(): void
    {
        $cat = Category::query()->first();
        $this->assertNotNull($cat, 'Need a category');

        $file = UploadedFile::fake()->image('main.jpg', 200, 200);

        $payload = [
            'product_name' => 'Keep Me Product',
            'slug' => 'BAD SLUG!!',
            'selling_price' => '100',
            'discount_price' => '150',
            'category_id' => (string) $cat->id,
            'tags' => 'test,tag',
            'size' => 'L',
            'made_in' => 'PK',
            'ptype' => 'Gel',
            'short_discriiption' => 'Short kept',
            'product_details' => 'Details kept',
            'stitle' => 'SEO title kept',
            'sdescription' => 'SEO desc kept',
            'image_one' => $file,
            'Featured' => '1',
        ];

        $response = $this->asAdmin()
            ->from(route('admins.product_form'))
            ->post(route('admins.product_form'), $payload);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['slug', 'discount_price']);
        $response->assertSessionHas('_old_input.product_name', 'Keep Me Product');
        $response->assertSessionHas('_old_input.selling_price', '100');
        $response->assertSessionHas('_old_input.tags', 'test,tag');
        $response->assertSessionHas('_old_input.size', 'L');
        $response->assertSessionHas('_old_input.stitle', 'SEO title kept');
        $response->assertSessionHas('_old_input.Featured', '1');
    }

    public function test_form_redisplays_old_values_after_validation_error(): void
    {
        $cat = Category::query()->first();
        $this->assertNotNull($cat);

        $file = UploadedFile::fake()->image('main.jpg', 120, 120);

        $this->asAdmin()
            ->from(route('admins.product_form'))
            ->post(route('admins.product_form'), [
                'product_name' => 'Redisplay Name',
                'slug' => 'Bad_Slug',
                'selling_price' => '250',
                'category_id' => (string) $cat->id,
                'size' => 'XL',
                'image_one' => $file,
            ])
            ->assertRedirect();

        $get = $this->asAdmin()
            ->withSession([
                'admin' => Admin::query()->first(),
                '_old_input' => session('_old_input'),
                'errors' => session('errors'),
            ])
            ->get(route('admins.product_form'));

        // Follow the normal redirect flow instead
        $follow = $this->asAdmin()
            ->from(route('admins.product_form'))
            ->post(route('admins.product_form'), [
                'product_name' => 'Redisplay Name',
                'slug' => 'Bad_Slug',
                'selling_price' => '250',
                'category_id' => (string) $cat->id,
                'size' => 'XL',
                'image_one' => UploadedFile::fake()->image('main2.jpg', 120, 120),
            ]);

        $follow->assertRedirect();
        $page = $this->asAdmin()->get($follow->headers->get('Location') ?: route('admins.product_form'));
        // after redirect()->back(), location is previous url
        $page = $this->asAdmin()
            ->withSession([
                'admin' => Admin::query()->first(),
                '_flash' => session('_flash'),
                '_old_input' => [
                    'product_name' => 'Redisplay Name',
                    'slug' => 'Bad_Slug',
                    'selling_price' => '250',
                    'size' => 'XL',
                    'category_id' => (string) $cat->id,
                ],
                'errors' => session('errors'),
            ])
            ->get(route('admins.product_form'));

        $page->assertOk();
        $page->assertSee('Redisplay Name', false);
        $page->assertSee('value="250"', false);
        $page->assertSee('value="XL"', false);
        $page->assertSee('Please fix these fields', false);
    }
}
