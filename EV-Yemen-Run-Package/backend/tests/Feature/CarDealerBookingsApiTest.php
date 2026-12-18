<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CarDealerBookingsApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false,
        ]]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        Schema::create('users', function (Blueprint $table): void {
            $table->id(); $table->string('name'); $table->string('email'); $table->timestamp('email_verified_at')->nullable();
            $table->string('password'); $table->string('user_type'); $table->string('status')->default('active');
            $table->string('phone')->nullable(); $table->timestamps();
        });
        Schema::create('verified_users', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary(); $table->string('request_status');
        });
        Schema::create('car_dealers', function (Blueprint $table): void { $table->unsignedBigInteger('user_id')->primary(); });
        Schema::create('showrooms', function (Blueprint $table): void {
            $table->increments('showroom_id'); $table->string('showroom_name'); $table->unsignedBigInteger('user_id');
            $table->string('review_status')->default('approved'); $table->boolean('is_available')->default(true);
        });
        Schema::create('manufacturers', function (Blueprint $table): void { $table->increments('manufacturer_id'); $table->string('manufacturer_name'); });
        Schema::create('models', function (Blueprint $table): void {
            $table->increments('model_id'); $table->string('model_name'); $table->unsignedInteger('manufacturer_id');
            $table->unsignedSmallInteger('manufacturing_year'); $table->decimal('battery_capacity', 8, 2);
            $table->unsignedSmallInteger('range_km')->nullable(); $table->string('charger_type');
        });
        Schema::create('cars', function (Blueprint $table): void {
            $table->increments('car_id'); $table->unsignedInteger('model_id'); $table->decimal('price', 12, 2);
            $table->string('car_status'); $table->text('description')->nullable(); $table->unsignedBigInteger('dealer_id');
            $table->unsignedInteger('showroom_id')->nullable();
            $table->string('review_status')->default('approved'); $table->text('rejection_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable(); $table->timestamp('submitted_at')->nullable();
        });
        Schema::create('car_images', function (Blueprint $table): void {
            $table->increments('car_image_id'); $table->unsignedInteger('car_id'); $table->string('image_path');
            $table->string('original_name')->nullable(); $table->unsignedSmallInteger('sort_order')->default(0);
        });
        Schema::create('customers', function (Blueprint $table): void { $table->unsignedBigInteger('user_id')->primary(); $table->string('current_location')->nullable(); });
        Schema::create('bookings', function (Blueprint $table): void {
            $table->increments('booking_id'); $table->date('booking_date'); $table->string('booking_status', 50);
            $table->date('receipt_date'); $table->unsignedBigInteger('customer_id'); $table->unsignedInteger('car_id');
        });
        Schema::create('payments', function (Blueprint $table): void {
            $table->increments('payment_id'); $table->decimal('paid_amount', 12, 2); $table->string('payment_status');
            $table->string('payment_method'); $table->date('payment_date'); $table->unsignedInteger('booking_id');
        });
    }

    public function test_dealer_lists_only_bookings_for_cars_they_own_with_real_related_data(): void
    {
        $dealer = $this->dealer();
        $otherDealer = $this->dealer('other@example.test');
        $customer = $this->customer();
        $owned = $this->car($dealer, 'BYD', 'Atto 3');
        $notOwned = $this->car($otherDealer, 'Tesla', 'Model 3');
        $bookingId = $this->booking($customer, $owned, 'pending');
        $this->booking($customer, $notOwned, 'pending');
        DB::table('payments')->insert([
            'paid_amount' => 500000, 'payment_status' => 'paid', 'payment_method' => 'wallet',
            'payment_date' => '2026-12-01', 'booking_id' => $bookingId,
        ]);

        $this->actingAs($dealer)->getJson('/api/auth/car-dealer/bookings')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $bookingId)
            ->assertJsonPath('data.0.customer.name', 'Customer One')
            ->assertJsonPath('data.0.car.model', 'Atto 3')
            ->assertJsonPath('data.0.status', 'pending')
            ->assertJsonPath('data.0.payment.amount', 500000);
    }

    public function test_dealer_can_update_only_owned_booking_through_allowed_transitions(): void
    {
        $dealer = $this->dealer();
        $otherDealer = $this->dealer('other@example.test');
        $customer = $this->customer();
        $ownedId = $this->booking($customer, $this->car($dealer), 'pending');
        $otherId = $this->booking($customer, $this->car($otherDealer), 'pending');

        $this->actingAs($dealer)->patchJson('/api/auth/car-dealer/bookings/'.$ownedId.'/status', ['status' => 'confirmed'])
            ->assertOk()->assertJsonPath('data.status', 'confirmed')->assertJsonPath('data.status_label', 'قيد التنفيذ');
        $this->assertDatabaseHas('bookings', ['booking_id' => $ownedId, 'booking_status' => 'confirmed']);

        $this->patchJson('/api/auth/car-dealer/bookings/'.$ownedId.'/status', ['status' => 'completed'])
            ->assertOk()->assertJsonPath('data.status', 'completed');
        $this->assertDatabaseHas('bookings', ['booking_id' => $ownedId, 'booking_status' => 'completed']);

        $this->patchJson('/api/auth/car-dealer/bookings/'.$otherId.'/status', ['status' => 'cancelled'])->assertNotFound();
        $this->assertDatabaseHas('bookings', ['booking_id' => $otherId, 'booking_status' => 'pending']);
        $this->patchJson('/api/auth/car-dealer/bookings/'.$ownedId.'/status', ['status' => 'confirmed'])
            ->assertStatus(409)->assertJsonPath('code', 'invalid_booking_transition');
    }

    public function test_branch_context_limits_bookings_to_cars_assigned_to_that_showroom(): void
    {
        $dealer = $this->dealer();
        $customer = $this->customer();
        $branchIds = DB::table('showrooms')->where('user_id', $dealer->id)->pluck('showroom_id')->all();
        $secondBranch = DB::table('showrooms')->insertGetId([
            'user_id' => $dealer->id, 'showroom_name' => 'Second branch', 'review_status' => 'approved', 'is_available' => true,
        ]);
        $firstCar = $this->car($dealer, 'Maker A', 'Model A', (int) $branchIds[0]);
        $secondCar = $this->car($dealer, 'Maker B', 'Model B', (int) $secondBranch);
        $firstBooking = $this->booking($customer, $firstCar, 'pending');
        $this->booking($customer, $secondCar, 'pending');

        $this->actingAs($dealer)->getJson('/api/auth/car-dealer/bookings?showroom_id='.$branchIds[0])
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $firstBooking);
        $this->actingAs($dealer)->getJson('/api/auth/car-dealer/bookings?showroom_id=999999')
            ->assertNotFound();
    }

    public function test_new_booking_can_be_cancelled_and_unapproved_dealer_cannot_access_api(): void
    {
        $dealer = $this->dealer();
        $bookingId = $this->booking($this->customer(), $this->car($dealer), 'pending');
        $this->actingAs($dealer)->patchJson('/api/auth/car-dealer/bookings/'.$bookingId.'/status', ['status' => 'cancelled'])
            ->assertOk()->assertJsonPath('data.status', 'cancelled');

        $pending = $this->dealer('pending@example.test', 'pending');
        $this->actingAs($pending)->getJson('/api/auth/car-dealer/bookings')->assertForbidden()
            ->assertJsonPath('code', 'dealer_not_approved');
    }

    private function dealer(string $email = 'dealer@example.test', string $approval = 'approved'): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => 'Dealer', 'email' => $email, 'email_verified_at' => now(), 'password' => bcrypt('secret'),
            'user_type' => 'car_dealer', 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('car_dealers')->insert(['user_id' => $id]);
        DB::table('verified_users')->insert(['user_id' => $id, 'request_status' => $approval]);
        DB::table('showrooms')->insert([
            'user_id' => $id, 'showroom_name' => 'Showroom '.$id, 'review_status' => 'approved', 'is_available' => true,
        ]);
        return User::query()->findOrFail($id);
    }

    private function customer(): int
    {
        $id = DB::table('users')->insertGetId([
            'name' => 'Customer One', 'email' => 'customer@example.test', 'email_verified_at' => now(),
            'password' => bcrypt('secret'), 'user_type' => 'customer', 'status' => 'active',
            'phone' => '777123456', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('customers')->insert(['user_id' => $id, 'current_location' => 'Sanaa']);
        return $id;
    }

    private function car(User $dealer, string $manufacturer = 'Test Maker', string $name = 'Test Model', ?int $showroomId = null): int
    {
        $manufacturerId = DB::table('manufacturers')->insertGetId(['manufacturer_name' => $manufacturer]);
        $modelId = DB::table('models')->insertGetId([
            'model_name' => $name, 'manufacturer_id' => $manufacturerId, 'manufacturing_year' => 2024,
            'battery_capacity' => 72, 'range_km' => 410, 'charger_type' => 'CCS2',
        ]);
        return DB::table('cars')->insertGetId([
            'model_id' => $modelId, 'price' => 12000000, 'car_status' => 'available',
            'dealer_id' => $dealer->id,
            'showroom_id' => $showroomId ?? DB::table('showrooms')->where('user_id', $dealer->id)->value('showroom_id'),
            'review_status' => 'approved',
        ]);
    }

    private function booking(int $customerId, int $carId, string $status): int
    {
        return DB::table('bookings')->insertGetId([
            'booking_date' => '2026-12-01', 'booking_status' => $status, 'receipt_date' => '2026-12-01',
            'customer_id' => $customerId, 'car_id' => $carId,
        ]);
    }
}
