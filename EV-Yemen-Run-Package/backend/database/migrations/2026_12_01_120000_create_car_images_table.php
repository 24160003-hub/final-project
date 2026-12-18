<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_images', function (Blueprint $table): void {
            $table->id('car_image_id');
            $table->unsignedBigInteger('car_id');
            $table->string('image_path', 500);
            $table->string('original_name')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreign('car_id')->references('car_id')->on('cars')->cascadeOnDelete();
            $table->index(['car_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_images');
    }
};
