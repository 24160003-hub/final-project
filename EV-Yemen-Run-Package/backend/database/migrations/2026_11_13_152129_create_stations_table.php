
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stations')) {
            Schema::create('stations', function (Blueprint $table) {
                // Primary Key
                $table->id('station_id');

                // Station Attributes
                $table->string('station_name');
                $table->string('address');
                $table->unsignedInteger('charger_count');
                $table->string('station_image');
                $table->decimal('latitude', 10, 7);
                $table->decimal('longitude', 10, 7);
                $table->string('contact_number', 20);
                $table->time('opening_time');
                $table->time('closing_time');
                $table->string('station_status', 30);

                // Foreign Keys
                $table->unsignedBigInteger('owner_id');
                $table->unsignedBigInteger('admin_id')->nullable();

                // Station Owner Relationship
                $table->foreign('owner_id')
                    ->references('user_id')
                    ->on('station_owners')
                    ->cascadeOnDelete();

                // Admin Approval Relationship
                $table->foreign('admin_id')
                    ->references('admin_id')
                    ->on('admins')
                    ->nullOnDelete();
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('stations');
    }
};
