<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('models')) {
            Schema::create('models', function (Blueprint $table) {
                $table->id('model_id');

                $table->string('model_name');
                $table->unsignedBigInteger('manufacturer_id');
                $table->unsignedSmallInteger('manufacturing_year');
                $table->decimal('battery_capacity', 8, 2);
                $table->string('charger_type');

                // The manufacturer_id foreign key is added by the manufacturers migration.
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('models');
    }
};