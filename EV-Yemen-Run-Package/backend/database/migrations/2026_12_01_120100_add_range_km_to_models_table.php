<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('models', 'range_km')) {
            Schema::table('models', function (Blueprint $table): void {
                $table->unsignedSmallInteger('range_km')->nullable()->after('battery_capacity');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('models', 'range_km')) {
            Schema::table('models', function (Blueprint $table): void {
                $table->dropColumn('range_km');
            });
        }
    }
};
