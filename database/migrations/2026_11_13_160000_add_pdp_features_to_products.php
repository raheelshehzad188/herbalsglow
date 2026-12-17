<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPdpFeaturesToProducts extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('products')) {
            return;
        }
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'pdp_features')) {
                $table->text('pdp_features')->nullable();
            }
        });
    }

    public function down()
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'pdp_features')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('pdp_features');
            });
        }
    }
}
