<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTestimonialsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('testimonials')) {
            return;
        }
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('store_id')->nullable()->index();
            $table->string('name', 120);
            $table->string('city', 120)->nullable();
            $table->text('text')->nullable();
            $table->unsignedTinyInteger('stars')->default(5);
            $table->string('image', 255)->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->unsignedTinyInteger('status')->default(1);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('testimonials');
    }
}
