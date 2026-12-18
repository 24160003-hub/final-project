<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_providers', function (Blueprint $table) {
            $table->string('provider_subtype', 40)->nullable();
        });

        Schema::table('facilities', function (Blueprint $table) {
            $table->string('facility_city')->nullable();
            $table->string('business_category')->nullable();
            $table->string('commercial_registration_number')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('facilities', function (Blueprint $table) {
            $table->dropUnique(['commercial_registration_number']);
            $table->dropColumn([
                'facility_city',
                'business_category',
                'commercial_registration_number',
            ]);
        });

        Schema::table('service_providers', function (Blueprint $table) {
            $table->dropColumn('provider_subtype');
        });
    }
};
