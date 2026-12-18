<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('car_dealers', 'notification_preferences')) {
            Schema::table('car_dealers', function (Blueprint $table): void {
                $table->json('notification_preferences')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Intentionally retain preferences to avoid destructive rollback of user settings.
    }
};
