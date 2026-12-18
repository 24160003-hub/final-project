<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('verified_users')) {
            return;
        }

        Schema::table('verified_users', function (Blueprint $table) {
            if (! Schema::hasColumn('verified_users', 'rejection_reason')) {
                $table->text('rejection_reason')
                    ->nullable()
                    ->after('request_status');
            }

            if (! Schema::hasColumn('verified_users', 'reviewed_at')) {
                $table->timestamp('reviewed_at')
                    ->nullable()
                    ->after('rejection_reason');
            }
        });
    }

    public function down(): void
    {
        Schema::table('verified_users', function (Blueprint $table) {
            $table->dropColumn([
                'rejection_reason',
                'reviewed_at',
            ]);
        });
    }
};
