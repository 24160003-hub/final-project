<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stations') && Schema::hasColumn('stations', 'review_status')) {
            Schema::table('stations', function (Blueprint $table) {
                $table->string('review_status')->default('not_submitted')->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('stations') && Schema::hasColumn('stations', 'review_status')) {
            Schema::table('stations', function (Blueprint $table) {
                $table->string('review_status')->default('pending')->change();
            });
        }
    }
};
