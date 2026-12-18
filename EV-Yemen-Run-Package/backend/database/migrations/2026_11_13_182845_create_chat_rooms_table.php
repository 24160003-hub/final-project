<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('chat_rooms')) {
            Schema::create('chat_rooms', function (Blueprint $table) {

                $table->id('room_id');

                $table->string('sender_type', 50);
                $table->date('creation_date');

                $table->unsignedBigInteger('customer_id');
                $table->unsignedBigInteger('dealer_id');

                $table->foreign('customer_id')
                    ->references('user_id')
                    ->on('customers')
                    ->cascadeOnDelete();

                $table->foreign('dealer_id')
                    ->references('user_id')
                    ->on('car_dealers')
                    ->cascadeOnDelete();
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('chat_rooms');
    }
};