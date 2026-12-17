<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('media')) {
            Schema::create('media', function (Blueprint $table) {
                $table->increments('id');
                $table->text('name')->nullable();
                $table->text('icon')->nullable();
                $table->text('link')->nullable();
                $table->timestamps();
            });
            return;
        }

        try {
            $hasPk = collect(DB::select("SHOW KEYS FROM `media` WHERE Key_name = 'PRIMARY'"))->isNotEmpty();
            if (!$hasPk) {
                DB::statement('ALTER TABLE `media` ADD PRIMARY KEY (`id`)');
            }
        } catch (\Throwable $e) {
        }

        try {
            DB::statement('ALTER TABLE `media` MODIFY `id` INT(11) NOT NULL AUTO_INCREMENT');
        } catch (\Throwable $e) {
        }

        foreach (['name', 'icon', 'link'] as $col) {
            if (Schema::hasColumn('media', $col)) {
                try {
                    DB::statement("ALTER TABLE `media` MODIFY `{$col}` TEXT NULL");
                } catch (\Throwable $e) {
                }
            }
        }
    }

    public function down(): void
    {
        // keep table
    }
};
