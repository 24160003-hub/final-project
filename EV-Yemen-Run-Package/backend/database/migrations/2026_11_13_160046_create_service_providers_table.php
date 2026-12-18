
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('service_providers')) {
            Schema::create('service_providers', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->primary();

                $table->string('service_provider_status', 30);
                $table->string('service_type', 50);

                $table->foreign('user_id')
                    ->references('user_id')
                    ->on('verified_users')
                    ->cascadeOnDelete();
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('service_providers');
    }
};
