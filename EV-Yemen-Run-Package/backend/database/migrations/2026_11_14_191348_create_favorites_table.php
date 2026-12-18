
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('favorites')) {
            Schema::create('favorites', function (Blueprint $table) {

                // Favorite attributes
                $table->id('favorite_id');
                $table->string('favorite_type', 100);
                $table->date('date_added');

                // Customer relationship
                $table->unsignedBigInteger('customer_id');

                $table->foreign('customer_id')
                    ->references('user_id')
                    ->on('customers')
                    ->cascadeOnDelete();

                // Favorite target: car or station
                $table->unsignedBigInteger('car_id')->nullable();
                $table->unsignedBigInteger('station_id')->nullable();

                $table->foreign('car_id')
                    ->references('car_id')
                    ->on('cars')
                    ->cascadeOnDelete();

                $table->foreign('station_id')
                    ->references('station_id')
                    ->on('stations')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }

};
