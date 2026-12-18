<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $tables = [
        'stations',
        'facilities',
        'showrooms',
        'cars',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $needsApprovedBackfill = ! Schema::hasColumn($table, 'review_status');

            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                if (! Schema::hasColumn($table, 'review_status')) {
                    $blueprint->string('review_status')->default('pending');
                }

                if (! Schema::hasColumn($table, 'rejection_reason')) {
                    $blueprint->text('rejection_reason')->nullable();
                }

                if (! Schema::hasColumn($table, 'reviewed_at')) {
                    $blueprint->timestamp('reviewed_at')->nullable();
                }
            });

            // Existing rows become approved only when this migration creates the
            // review lifecycle column for the first time. Re-running an
            // unrecorded migration never overwrites later admin decisions.
            if ($needsApprovedBackfill) {
                DB::table($table)->where('review_status', 'pending')->update([
                    'review_status' => 'approved',
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn([
                    'review_status',
                    'rejection_reason',
                    'reviewed_at',
                ]);
            });
        }
    }
};
