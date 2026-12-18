<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('station_owners', function (Blueprint $table) {
            $table->string('facility_name')->nullable();
            $table->string('facility_type')->nullable();
            $table->string('city', 120)->nullable();
            $table->string('address')->nullable();
            $table->string('commercial_register', 120)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('facility_image')->nullable();
            $table->json('notification_preferences')->nullable();
        });

        Schema::table('chargers', function (Blueprint $table) {
            $table->string('charger_code', 80)->nullable();
            $table->decimal('price_per_kwh', 10, 2)->default(0);
            $table->unique(['station_id', 'charger_code']);
        });

        Schema::create('station_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_reference', 32)->unique();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('station_id');
            $table->unsignedBigInteger('charger_id');
            $table->dateTime('start_time');
            $table->dateTime('end_time');
            $table->unsignedInteger('duration_minutes');
            $table->decimal('estimated_kwh', 10, 2)->nullable();
            $table->decimal('total_amount', 12, 2);
            $table->string('status', 30)->default('pending');
            $table->text('cancellation_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['station_id', 'status', 'start_time', 'end_time'], 'station_bookings_overlap_lookup');
            $table->foreign('customer_id')->references('user_id')->on('customers')->cascadeOnDelete();
            $table->foreign('station_id')->references('station_id')->on('stations')->cascadeOnDelete();
            $table->foreign(['station_id', 'charger_id'])->references(['station_id', 'charger_id'])->on('chargers')->cascadeOnDelete();
        });

        Schema::table('ratings', function (Blueprint $table) {
            $table->text('owner_reply')->nullable();
            $table->timestamp('replied_at')->nullable();
        });

        Schema::table('user_notifications', function (Blueprint $table) {
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
        });

        Schema::create('station_owner_branches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('owner_id');
            $table->string('branch_name');
            $table->string('address');
            $table->string('contact_number', 20)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
            $table->foreign('owner_id')->references('user_id')->on('station_owners')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('user_notifications', fn (Blueprint $table) => $table->dropColumn(['is_read', 'read_at']));
        Schema::table('ratings', fn (Blueprint $table) => $table->dropColumn(['owner_reply', 'replied_at']));
        Schema::dropIfExists('station_owner_branches');
        Schema::dropIfExists('station_bookings');
        Schema::table('chargers', function (Blueprint $table) {
            $table->dropUnique(['station_id', 'charger_code']);
            $table->dropColumn(['charger_code', 'price_per_kwh']);
        });
        Schema::table('station_owners', fn (Blueprint $table) => $table->dropColumn([
            'facility_name', 'facility_type', 'city', 'address', 'commercial_register',
            'latitude', 'longitude', 'facility_image', 'notification_preferences',
        ]));
    }
};
