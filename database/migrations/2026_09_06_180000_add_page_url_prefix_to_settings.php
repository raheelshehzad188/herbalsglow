<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPageUrlPrefixToSettings extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('setting')) {
            return;
        }
        if (!Schema::hasColumn('setting', 'page_url_prefix')) {
            Schema::table('setting', function (Blueprint $table) {
                $table->string('page_url_prefix', 20)->nullable()->default('pages');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('setting') && Schema::hasColumn('setting', 'page_url_prefix')) {
            Schema::table('setting', function (Blueprint $table) {
                $table->dropColumn('page_url_prefix');
            });
        }
    }
}
