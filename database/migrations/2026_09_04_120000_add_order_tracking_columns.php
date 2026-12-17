<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'dstatus')) {
                $table->tinyInteger('dstatus')->nullable()->default(0)->after('status');
            }
            if (!Schema::hasColumn('orders', 'shipping_company')) {
                $table->string('shipping_company')->nullable()->after('payment_method');
            }
            if (!Schema::hasColumn('orders', 'track_no')) {
                $table->string('track_no')->nullable()->after('shipping_company');
            }
            if (!Schema::hasColumn('orders', 'track_url')) {
                $table->string('track_url')->nullable()->after('track_no');
            }
            if (!Schema::hasColumn('orders', 'note')) {
                $table->text('note')->nullable()->after('track_url');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            foreach (['dstatus', 'shipping_company', 'track_no', 'track_url', 'note'] as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
