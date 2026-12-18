<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_activity_notification_states', function (Blueprint $table) {
            $table->unsignedBigInteger('last_notification_id')->default(0);
        });

        $latestExistingNotificationId = (int) DB::table('notifications')
            ->where('notification_type', 'branch_review')
            ->max('notification_id');

        DB::table('admin_activity_notification_states')->update([
            'last_notification_id' => $latestExistingNotificationId,
        ]);
    }

    public function down(): void
    {
        Schema::table('admin_activity_notification_states', function (Blueprint $table) {
            $table->dropColumn('last_notification_id');
        });
    }
};
