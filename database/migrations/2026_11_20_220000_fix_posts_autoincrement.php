<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['posts', 'post_categories'] as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            try {
                $hasPk = collect(DB::select("SHOW KEYS FROM `{$table}` WHERE Key_name = 'PRIMARY'"))->isNotEmpty();
                if (!$hasPk) {
                    DB::statement("ALTER TABLE `{$table}` ADD PRIMARY KEY (`id`)");
                }
            } catch (\Throwable $e) {
                // ignore if already present
            }
            try {
                DB::statement("ALTER TABLE `{$table}` MODIFY `id` INT(11) NOT NULL AUTO_INCREMENT");
            } catch (\Throwable $e) {
                // ignore if already autoincrement
            }
        }
    }

    public function down(): void
    {
        // irreversible safely
    }
};
