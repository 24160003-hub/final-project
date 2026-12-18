
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {

                $table->id('payment_id');

                $table->decimal('paid_amount', 12, 2);
                $table->string('payment_status', 50);
                $table->string('payment_method', 100);
                $table->date('payment_date');

                // Booking relationship (1:1)
                $table->unsignedBigInteger('booking_id')->unique();

                $table->foreign('booking_id')
                    ->references('booking_id')
                    ->on('bookings')
                    ->cascadeOnDelete();
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
