
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cars')) {
            Schema::create('cars', function (Blueprint $table) {
                $table->id('car_id');

                $table->unsignedBigInteger('model_id');
                $table->decimal('price', 12, 2);
                $table->string('car_status', 50);
                $table->text('description')->nullable();
                $table->unsignedBigInteger('dealer_id');

                // The model_id foreign key is added after models and manufacturers exist.

                $table->foreign('dealer_id')
                    ->references('user_id')
                    ->on('car_dealers')
                    ->cascadeOnDelete();
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('cars');
    }
};
