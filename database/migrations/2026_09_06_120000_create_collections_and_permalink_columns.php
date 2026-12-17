<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateCollectionsAndPermalinkColumns extends Migration
{
    public function up()
    {
        if (Schema::hasTable('setting')) {
            Schema::table('setting', function (Blueprint $table) {
                if (!Schema::hasColumn('setting', 'product_url_prefix')) {
                    $table->string('product_url_prefix', 20)->default('product')->nullable();
                }
            });
            Schema::table('setting', function (Blueprint $table) {
                if (!Schema::hasColumn('setting', 'category_url_prefix')) {
                    $table->string('category_url_prefix', 20)->default('category')->nullable();
                }
                if (!Schema::hasColumn('setting', 'collection_url_prefix')) {
                    $table->string('collection_url_prefix', 20)->default('collections')->nullable();
                }
            });
        }

        if (!Schema::hasTable('collections')) {
            Schema::create('collections', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('store_id')->nullable()->index();
                $table->string('name');
                $table->string('slug')->nullable()->index();
                $table->tinyInteger('status')->default(1);
                $table->string('image')->nullable();
                $table->text('short_description')->nullable();
                $table->integer('sort')->default(0);
                $table->integer('home_sort')->default(0);
                $table->boolean('show_on_home')->default(0);
                $table->string('shopify_collection_id')->nullable()->index();
                $table->string('shopify_handle')->nullable();
                $table->timestamps();
            });
        }

        // Copy previously imported Shopify collections from categories → collections
        if (Schema::hasTable('categories') && Schema::hasTable('collections') && Schema::hasColumn('categories', 'shopify_collection_id')) {
            $rows = DB::table('categories')
                ->whereNotNull('shopify_collection_id')
                ->where('shopify_collection_id', '!=', '')
                ->get();
            foreach ($rows as $row) {
                $exists = DB::table('collections')
                    ->where('store_id', $row->store_id ?? null)
                    ->where(function ($q) use ($row) {
                        $q->where('shopify_collection_id', $row->shopify_collection_id);
                        if (!empty($row->slug)) {
                            $q->orWhere('slug', $row->slug);
                        }
                    })
                    ->exists();
                if ($exists) {
                    continue;
                }
                DB::table('collections')->insert([
                    'store_id' => $row->store_id ?? null,
                    'name' => $row->name,
                    'slug' => $row->slug,
                    'status' => $row->status ?? 1,
                    'image' => $row->image ?? null,
                    'short_description' => $row->short_description ?? null,
                    'sort' => $row->sort ?? 0,
                    'home_sort' => $row->home_sort ?? 0,
                    'show_on_home' => $row->show_on_home ?? 0,
                    'shopify_collection_id' => $row->shopify_collection_id,
                    'shopify_handle' => $row->shopify_handle ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down()
    {
        Schema::dropIfExists('collections');
        if (Schema::hasTable('setting')) {
            Schema::table('setting', function (Blueprint $table) {
                if (Schema::hasColumn('setting', 'collection_url_prefix')) {
                    $table->dropColumn('collection_url_prefix');
                }
                if (Schema::hasColumn('setting', 'category_url_prefix')) {
                    $table->dropColumn('category_url_prefix');
                }
            });
        }
    }
}
