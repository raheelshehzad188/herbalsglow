<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddHomepageFieldsToRating extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('rating')) {
            return;
        }

        $columns = Schema::getColumnListing('rating');
        Schema::table('rating', function (Blueprint $table) use ($columns) {
            if (!in_array('image', $columns, true)) {
                $table->string('image')->nullable();
            }
            if (!in_array('city', $columns, true)) {
                $table->string('city', 120)->nullable();
            }
            if (!in_array('show_on_home', $columns, true)) {
                $table->unsignedTinyInteger('show_on_home')->default(0);
            }
        });
    }

    public function down()
    {
        if (!Schema::hasTable('rating')) {
            return;
        }

        $columns = Schema::getColumnListing('rating');
        Schema::table('rating', function (Blueprint $table) use ($columns) {
            $drop = array_values(array_intersect(['image', 'city', 'show_on_home'], $columns));
            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
}
