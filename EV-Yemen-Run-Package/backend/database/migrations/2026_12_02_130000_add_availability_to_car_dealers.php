<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('car_dealers', 'is_available')) {
            Schema::table('car_dealers', function (Blueprint $table): void {
                $table->boolean('is_available')->default(true);
            });
        }
    }

    public function down(): void
    {
        // Keep account availability state when rolling back unrelated releases.
    }
};
