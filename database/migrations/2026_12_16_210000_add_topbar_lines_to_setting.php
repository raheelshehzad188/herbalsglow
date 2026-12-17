<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTopbarLinesToSetting extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('setting')) {
            return;
        }
        foreach (['topbar_1', 'topbar_2', 'topbar_3'] as $column) {
            if (!Schema::hasColumn('setting', $column)) {
                Schema::table('setting', function (Blueprint $table) use ($column) {
                    $table->string($column, 120)->nullable();
                });
            }
        }
    }

    public function down()
    {
        if (!Schema::hasTable('setting')) {
            return;
        }
        Schema::table('setting', function (Blueprint $table) {
            foreach (['topbar_1', 'topbar_2', 'topbar_3'] as $column) {
                if (Schema::hasColumn('setting', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
}
