<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stations') && ! Schema::hasColumn('stations', 'city')) {
            Schema::table('stations', function (Blueprint $table) {
                $table->string('city', 120)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('stations') && Schema::hasColumn('stations', 'city')) {
            Schema::table('stations', fn (Blueprint $table) => $table->dropColumn('city'));
        }
    }
};
