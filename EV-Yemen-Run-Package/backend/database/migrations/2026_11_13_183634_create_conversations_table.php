
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('conversations')) {
            Schema::create('conversations', function (Blueprint $table) {

                $table->id('conversation_id');

                $table->dateTime('date_time');
                $table->string('status', 50);
                $table->text('content');

                $table->unsignedBigInteger('room_id');

                $table->foreign('room_id')
                    ->references('room_id')
                    ->on('chat_rooms')
                    ->cascadeOnDelete();
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
