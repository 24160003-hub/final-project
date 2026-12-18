<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('cars', 'showroom_id')) {
            Schema::table('cars', function (Blueprint $table): void {
                $table->unsignedBigInteger('showroom_id')->nullable()->after('dealer_id');
                $table->foreign('showroom_id')->references('showroom_id')->on('showrooms')->nullOnDelete();
                $table->index(['dealer_id', 'showroom_id']);
            });
        }

        if (! Schema::hasColumn('showrooms', 'is_available')) {
            Schema::table('showrooms', function (Blueprint $table): void {
                $table->boolean('is_available')->default(true)->after('review_status');
            });
            if (Schema::hasColumn('car_dealers', 'is_available')) {
                DB::statement('UPDATE showrooms SET is_available = (SELECT car_dealers.is_available FROM car_dealers WHERE car_dealers.user_id = showrooms.user_id) WHERE EXISTS (SELECT 1 FROM car_dealers WHERE car_dealers.user_id = showrooms.user_id)');
            }
        }
    }

    public function down(): void
    {
        // Preserve showroom assignments and availability data on rollback.
    }
};
