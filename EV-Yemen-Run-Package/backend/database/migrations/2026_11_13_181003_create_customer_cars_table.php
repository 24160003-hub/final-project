<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customer_cars')) {
            Schema::create('customer_cars', function (Blueprint $table) {
                $table->unsignedBigInteger('customer_id');
                $table->unsignedBigInteger('model_id');

                $table->primary(['customer_id', 'model_id']);

                $table->foreign('customer_id')
                    ->references('user_id')
                    ->on('customers')
                    ->cascadeOnDelete();

                $table->foreign('model_id')
                    ->references('model_id')
                    ->on('models')
                    ->cascadeOnDelete();
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('customer_cars');
    }
};