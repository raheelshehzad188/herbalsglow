<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddProductUrlPrefixToSettings extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('setting') || Schema::hasColumn('setting', 'product_url_prefix')) {
            return;
        }

        Schema::table('setting', function (Blueprint $table) {
            $table->string('product_url_prefix', 20)->default('product');
        });
    }

    public function down()
    {
        if (Schema::hasTable('setting') && Schema::hasColumn('setting', 'product_url_prefix')) {
            Schema::table('setting', function (Blueprint $table) {
                $table->dropColumn('product_url_prefix');
            });
        }
    }
}
