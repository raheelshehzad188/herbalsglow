<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPdpIngredientsToProducts extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('products')) {
            return;
        }
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'pdp_ingredients')) {
                $table->text('pdp_ingredients')->nullable();
            }
        });
    }

    public function down()
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'pdp_ingredients')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('pdp_ingredients');
            });
        }
    }
}
