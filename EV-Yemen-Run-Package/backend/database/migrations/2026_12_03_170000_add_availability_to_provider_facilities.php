<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('facilities', 'is_available')) {
            Schema::table('facilities', function (Blueprint $table): void {
                $table->boolean('is_available')->default(true);
            });

            // Preserve each provider's existing availability when moving it to branches.
            if (Schema::hasColumn('service_providers', 'is_available')) {
                DB::statement('UPDATE facilities SET is_available = (SELECT service_providers.is_available FROM service_providers WHERE service_providers.user_id = facilities.user_id) WHERE EXISTS (SELECT 1 FROM service_providers WHERE service_providers.user_id = facilities.user_id)');
            }
        }
    }

    public function down(): void
    {
        // Keep branch availability data on rollback to avoid losing user settings.
    }
};
