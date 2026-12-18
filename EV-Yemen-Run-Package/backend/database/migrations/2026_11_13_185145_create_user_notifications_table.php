
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_notifications')) {
            Schema::create('user_notifications', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('notification_id');

                // Composite Primary Key
                $table->primary(['user_id', 'notification_id']);

                // Foreign Keys
                $table->foreign('user_id')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete();

                $table->foreign('notification_id')
                    ->references('notification_id')
                    ->on('notifications')
                    ->cascadeOnDelete();
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('user_notifications');
    }
};
