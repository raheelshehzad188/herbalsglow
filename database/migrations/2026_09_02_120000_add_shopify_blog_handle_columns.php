<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddShopifyBlogHandleColumns extends Migration
{
    public function up()
    {
        $this->addColumnIfMissing('post_categories', 'shopify_blog_id', function (Blueprint $table) {
            $table->string('shopify_blog_id')->nullable();
        });
        $this->addColumnIfMissing('post_categories', 'shopify_handle', function (Blueprint $table) {
            $table->string('shopify_handle')->nullable();
        });
        $this->addColumnIfMissing('posts', 'shopify_article_id', function (Blueprint $table) {
            $table->string('shopify_article_id')->nullable();
        });
        $this->addColumnIfMissing('posts', 'shopify_handle', function (Blueprint $table) {
            $table->string('shopify_handle')->nullable();
        });
        $this->addColumnIfMissing('posts', 'shopify_blog_handle', function (Blueprint $table) {
            $table->string('shopify_blog_handle')->nullable();
        });
    }

    public function down()
    {
        // Keep mapping columns.
    }

    protected function addColumnIfMissing(string $table, string $column, \Closure $definition): void
    {
        if (!Schema::hasTable($table) || Schema::hasColumn($table, $column)) {
            return;
        }
        Schema::table($table, $definition);
    }
}
