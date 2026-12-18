<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_activity_notification_states')) {
            Schema::create('admin_activity_notification_states', function (Blueprint $table) {
                $table->unsignedBigInteger('admin_id')->primary();
                $table->unsignedBigInteger('last_verification_id')->default(0);
                $table->unsignedBigInteger('last_rating_id')->default(0);

                $table->foreign('admin_id')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete();
            });

            $verificationCursor = (int) (DB::table('verified_users')->max('user_id') ?? 0);
            $ratingCursor = (int) (DB::table('ratings')->max('rating_id') ?? 0);
            DB::table('admins')
                ->select('admin_id')
                ->orderBy('admin_id')
                ->chunk(500, function ($admins) use ($verificationCursor, $ratingCursor) {
                    $rows = $admins->map(fn ($admin) => [
                        'admin_id' => $admin->admin_id,
                        'last_verification_id' => $verificationCursor,
                        'last_rating_id' => $ratingCursor,
                    ])->all();

                    if ($rows !== []) {
                        DB::table('admin_activity_notification_states')->insert($rows);
                    }
                });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activity_notification_states');
    }
};
