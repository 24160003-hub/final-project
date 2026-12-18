
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('showrooms')) {
            Schema::create('showrooms', function (Blueprint $table) {
                $table->id('showroom_id');

                $table->string('showroom_name');
                $table->string('showroom_location');
                $table->string('commercial_registration_number');
                $table->string('showroom_address');

                $table->unsignedBigInteger('user_id');

                $table->foreign('user_id')
                    ->references('user_id')
                    ->on('car_dealers')
                    ->cascadeOnDelete();
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('showrooms');
    }
};
