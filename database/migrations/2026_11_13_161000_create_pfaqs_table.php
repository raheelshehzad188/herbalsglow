<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePfaqsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('pfaqs')) {
            Schema::create('pfaqs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id')->index();
                $table->text('question');
                $table->text('answer')->nullable();
                $table->integer('sort')->default(0);
                $table->timestamps();
            });
            return;
        }

        Schema::table('pfaqs', function (Blueprint $table) {
            $cols = Schema::getColumnListing('pfaqs');
            if (!in_array('sort', $cols, true)) {
                $table->integer('sort')->default(0);
            }
            if (!in_array('question', $cols, true) && in_array('ques', $cols, true) === false) {
                $table->text('question')->nullable();
            }
            if (!in_array('answer', $cols, true) && in_array('ans', $cols, true) === false) {
                $table->text('answer')->nullable();
            }
        });
    }

    public function down()
    {
        // Keep existing product FAQs.
    }
}
