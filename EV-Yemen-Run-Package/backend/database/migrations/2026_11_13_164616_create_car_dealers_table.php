
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('car_dealers')) {
            Schema::create('car_dealers', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->primary();

                $table->foreign('user_id')
                    ->references('user_id')
                    ->on('verified_users')
                    ->cascadeOnDelete();
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('car_dealers');
    }
};
