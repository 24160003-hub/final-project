<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ratings', function (Blueprint $table): void {
            $table->unsignedBigInteger('reviewer_user_id')->nullable()->after('customer_id');
            $table->foreign('reviewer_user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unsignedBigInteger('customer_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('ratings', function (Blueprint $table): void {
            $table->dropForeign(['reviewer_user_id']);
            $table->dropColumn('reviewer_user_id');
            $table->unsignedBigInteger('customer_id')->nullable(false)->change();
        });
    }
};
