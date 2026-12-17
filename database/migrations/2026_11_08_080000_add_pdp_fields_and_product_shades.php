<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPdpFieldsAndProductShades extends Migration
{
    public function up()
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                $cols = Schema::getColumnListing('products');
                if (!in_array('show_original_badge', $cols, true)) {
                    $table->unsignedTinyInteger('show_original_badge')->default(0);
                }
                if (!in_array('before_image', $cols, true)) {
                    $table->string('before_image')->nullable();
                }
                if (!in_array('after_image', $cols, true)) {
                    $table->string('after_image')->nullable();
                }
            });
        }

        if (!Schema::hasTable('product_shades')) {
            Schema::create('product_shades', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id')->index();
                $table->string('name');
                $table->string('color_code', 32)->nullable();
                $table->string('image')->nullable();
                $table->integer('sort')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('product_shades');
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                $cols = Schema::getColumnListing('products');
                $drop = array_values(array_intersect(['show_original_badge', 'before_image', 'after_image'], $cols));
                if ($drop) {
                    $table->dropColumn($drop);
                }
            });
        }
    }
}
