
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->id('notification_id');
                $table->text('content');
                $table->string('notification_title', 255);
                $table->string('notification_type', 100);
                $table->dateTime('notification_time');
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
