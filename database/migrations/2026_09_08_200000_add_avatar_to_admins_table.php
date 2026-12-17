<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAvatarToAdminsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('admins')) {
            return;
        }
        Schema::table('admins', function (Blueprint $table) {
            if (!Schema::hasColumn('admins', 'name')) {
                $table->string('name')->nullable()->after('id');
            }
            if (!Schema::hasColumn('admins', 'avatar')) {
                $table->string('avatar')->nullable()->after('email');
            }
        });
    }

    public function down()
    {
        if (Schema::hasTable('admins') && Schema::hasColumn('admins', 'avatar')) {
            Schema::table('admins', function (Blueprint $table) {
                $table->dropColumn('avatar');
            });
        }
    }
}
