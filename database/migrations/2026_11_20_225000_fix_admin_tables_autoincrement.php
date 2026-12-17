<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Many legacy admin tables were created without PRIMARY KEY / AUTO_INCREMENT on `id`,
 * so INSERT from admin forms failed with "Field 'id' doesn't have a default value".
 */
return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'boxes', 'colors', 'color', 'calarity', 'coupons', 'contact',
            'faq', 'faqs', 'home_cats', 'learn_setting', 'newsletters',
            'blog_cum', 'custom_order', 'pfaqs', 'posts', 'post_categories', 'media',
        ];

        foreach ($tables as $table) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'id')) {
                continue;
            }

            try {
                $hasPk = collect(DB::select("SHOW KEYS FROM `{$table}` WHERE Key_name = 'PRIMARY'"))->isNotEmpty();
                if (!$hasPk) {
                    DB::statement("ALTER TABLE `{$table}` ADD PRIMARY KEY (`id`)");
                }
            } catch (\Throwable $e) {
            }

            try {
                DB::statement("ALTER TABLE `{$table}` MODIFY `id` INT(11) NOT NULL AUTO_INCREMENT");
            } catch (\Throwable $e) {
            }

            try {
                $max = (int) DB::table($table)->max('id');
                if ($max > 0) {
                    DB::statement("ALTER TABLE `{$table}` AUTO_INCREMENT=" . ($max + 1));
                }
            } catch (\Throwable $e) {
            }
        }
    }

    public function down(): void
    {
        // irreversible safely
    }
};
