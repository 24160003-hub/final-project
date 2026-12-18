
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bookings')) {
            Schema::create('bookings', function (Blueprint $table) {
                $table->id('booking_id');

                // Booking attributes
                $table->date('booking_date');
                $table->string('booking_status', 50);
                $table->date('receipt_date');

                // Customer relationship
                $table->unsignedBigInteger('customer_id');

                $table->foreign('customer_id') 
                    ->references('user_id')
                    ->on('customers')
                    ->cascadeOnDelete();

                // Car relationship
                $table->unsignedBigInteger('car_id');

                $table->foreign('car_id')
                    ->references('car_id')
                    ->on('cars')
                    ->cascadeOnDelete();
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
