<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cars')) {
            return;
        }

        Schema::table('cars', function (Blueprint $table): void {
            if (! Schema::hasColumn('cars', 'condition')) {
                $table->string('condition', 10)->nullable();
            }
            if (! Schema::hasColumn('cars', 'mileage_km')) {
                $table->unsignedInteger('mileage_km')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Keep captured vehicle data if a migration rollback is requested.
    }
};
