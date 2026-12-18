<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
{
    if (! Schema::hasTable('station_owners')) {
        Schema::create('station_owners', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->primary();

            $table->foreign('user_id')
                ->references('user_id')
                ->on('verified_users')
                ->cascadeOnDelete();
        });
        }

}

    /**
     * Reverse the migrations.
     */
   public function down(): void
{
    Schema::dropIfExists('station_owners');
}
};
