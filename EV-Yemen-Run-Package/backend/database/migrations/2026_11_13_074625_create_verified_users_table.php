<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('verified_users')) {
            Schema::create('verified_users', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->primary();

                $table->string('request_status', 30)->default('pending');

                $table->foreign('user_id')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete();
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('verified_users');
    }
};