<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CarDealerCarsApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
                'foreign_key_constraints' => false,
            ],
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        Schema::create('users', function (Blueprint $table): void {
            $table->id(); $table->string('name'); $table->string('email');
            $table->timestamp('email_verified_at')->nullable(); $table->string('password');
            $table->string('user_type'); $table->string('status')->default('active');
            $table->timestamps();
        });
        Schema::create('verified_users', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary(); $table->string('request_status');
            $table->text('rejection_reason')->nullable(); $table->timestamp('reviewed_at')->nullable();
        });
        Schema::create('car_dealers', function (Blueprint $table): void { $table->unsignedBigInteger('user_id')->primary(); });
        Schema::create('showrooms', function (Blueprint $table): void {
            $table->increments('showroom_id'); $table->string('showroom_name'); $table->unsignedBigInteger('user_id');
            $table->string('review_status')->default('approved'); $table->boolean('is_available')->default(true);
        });
        Schema::create('admins', function (Blueprint $table): void { $table->unsignedBigInteger('admin_id')->primary(); $table->string('permission_level'); });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->increments('notification_id'); $table->text('content');
            $table->string('notification_title'); $table->string('notification_type'); $table->dateTime('notification_time');
        });
        Schema::create('user_notifications', function (Blueprint $table): void {
            $table->unsignedInteger('notification_id'); $table->unsignedBigInteger('user_id');
        });
        Schema::create('manufacturers', function (Blueprint $table): void { $table->increments('manufacturer_id'); $table->string('manufacturer_name'); });
        Schema::create('models', function (Blueprint $table): void {
            $table->increments('model_id'); $table->string('model_name'); $table->unsignedInteger('manufacturer_id');
            $table->unsignedSmallInteger('manufacturing_year'); $table->decimal('battery_capacity', 8, 2);
            $table->unsignedSmallInteger('range_km')->nullable(); $table->string('charger_type');
        });
        Schema::create('cars', function (Blueprint $table): void {
            $table->increments('car_id'); $table->unsignedInteger('model_id'); $table->decimal('price', 12, 2);
            $table->char('price_currency', 3)->default('YER');
            $table->string('car_status'); $table->text('description')->nullable(); $table->unsignedBigInteger('dealer_id');
            $table->unsignedInteger('showroom_id')->nullable();
            $table->string('review_status')->default('pending'); $table->text('rejection_reason')->nullable(); $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->string('condition', 10)->nullable(); $table->unsignedInteger('mileage_km')->nullable();
        });
        Schema::create('car_images', function (Blueprint $table): void {
            $table->increments('car_image_id'); $table->unsignedInteger('car_id'); $table->string('image_path');
            $table->string('original_name')->nullable(); $table->unsignedSmallInteger('sort_order')->default(0);
        });
        Schema::create('bookings', function (Blueprint $table): void { $table->increments('booking_id'); $table->unsignedInteger('car_id'); });
        Schema::create('ratings', function (Blueprint $table): void { $table->increments('rating_id'); $table->unsignedInteger('car_id')->nullable(); });
        Schema::create('favorites', function (Blueprint $table): void { $table->increments('favorite_id'); $table->unsignedInteger('car_id')->nullable(); });
        Schema::create('currency_exchange_rates', function (Blueprint $table): void {
            $table->id(); $table->decimal('usd_to_yer', 14, 6); $table->decimal('sar_to_yer', 14, 6);
            $table->dateTime('effective_at'); $table->unsignedBigInteger('updated_by')->nullable(); $table->timestamps();
        });
        DB::table('currency_exchange_rates')->insert([
            'usd_to_yer' => 535, 'sar_to_yer' => 141, 'effective_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $testRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ev-yemen-car-tests-'.bin2hex(random_bytes(6));
        mkdir($testRoot, 0777, true);
        config(['filesystems.disks.local.root' => $testRoot]);
        Storage::forgetDisk('local');
        $adminId = DB::table('users')->insertGetId([
            'name' => 'Review admin', 'email' => 'admin@example.test', 'email_verified_at' => now(),
            'password' => bcrypt('secret'), 'user_type' => 'admin', 'status' => 'active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('admins')->insert(['admin_id' => $adminId, 'permission_level' => 'admin']);
    }

    public function test_approved_dealer_can_create_list_and_read_owned_uploaded_car_image(): void
    {
        $dealer = $this->dealer();
        $showroomId = DB::table('showrooms')->where('user_id', $dealer->id)->value('showroom_id');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jh7sAAAAASUVORK5CYII=', true);
        $image = UploadedFile::fake()->createWithContent('ev.png', $png);
        $response = $this->actingAs($dealer)->post('/api/auth/car-dealer/cars', [
            'manufacturer' => 'Test maker', 'model' => 'Test model', 'year' => 2024,
            'battery_kwh' => 72.5, 'range_km' => 410, 'connector' => 'CCS2',
            'price' => 12000000, 'car_status' => 'available', 'showroom_id' => $showroomId,
            'condition' => 'new', 'mileage_km' => 0, 'images' => [$image],
        ], ['Accept' => 'application/json'])->assertCreated();

        $carId = $response->json('data.id');
        $this->assertSame('approved', $response->json('data.review_status'));
        $this->assertSame(410, $response->json('data.range_km'));
        $this->assertSame('new', $response->json('data.condition'));
        $this->assertSame(0, $response->json('data.mileage_km'));
        $this->assertDatabaseHas('cars', ['car_id' => $carId, 'dealer_id' => $dealer->id, 'showroom_id' => $showroomId, 'review_status' => 'approved', 'condition' => 'new', 'mileage_km' => 0]);
        $this->assertDatabaseHas('verified_users', ['user_id' => $dealer->id, 'request_status' => 'approved']);
        $this->assertDatabaseCount('car_images', 1);
        $this->assertDatabaseMissing('notifications', ['notification_type' => 'car_review']);
        $this->assertDatabaseCount('user_notifications', 0);

        $this->actingAs($dealer)->getJson('/api/auth/car-dealer/cars')->assertOk()
            ->assertJsonPath('data.0.id', $carId)
            ->assertJsonPath('data.0.images.0.original_name', 'ev.png');

        $filteredCars = $this->getJson('/api/customer/v1/cars?min_price=0&max_price=25000&price_currency=USD&sort=price_asc');
        $filteredCars->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.price_currency', 'YER')
            ->assertJsonPath('data.0.price_usd', 22429.91);

        $imageId = DB::table('car_images')->value('car_image_id');
        $path = DB::table('car_images')->value('image_path');
        $this->assertTrue(Storage::disk('local')->exists($path));
        $fileResponse = $this->actingAs($dealer)->get('/api/auth/car-dealer/cars/'.$carId.'/images/'.$imageId)
            ->assertOk()->assertHeader('content-type', 'image/png');
        ob_start();
        $fileResponse->baseResponse->sendContent();
        $body = ob_get_clean();
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $body);
        $this->assertSame(hash('sha256', Storage::disk('local')->get($path)), hash('sha256', $body));
    }

    public function test_dealer_can_upload_four_images_and_api_rejects_a_fifth(): void
    {
        $dealer = $this->dealer();
        $showroomId = DB::table('showrooms')->where('user_id', $dealer->id)->value('showroom_id');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jh7sAAAAASUVORK5CYII=', true);
        $fields = [
            'manufacturer' => 'Gallery maker', 'model' => 'Gallery model', 'year' => 2024,
            'battery_kwh' => 72.5, 'range_km' => 410, 'connector' => 'CCS2', 'price' => 12000000,
            'condition' => 'used', 'mileage_km' => 35000,
            'showroom_id' => $showroomId,
        ];
        $fourImages = [];
        for ($index = 1; $index <= 4; $index++) {
            $fourImages[] = UploadedFile::fake()->createWithContent('car-'.$index.'.png', $png);
        }

        $response = $this->actingAs($dealer)->post('/api/auth/car-dealer/cars', [
            ...$fields,
            'images' => $fourImages,
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonCount(4, 'data.images');

        $carId = $response->json('data.id');
        $imageRows = DB::table('car_images')->where('car_id', $carId)->orderBy('sort_order')->get();
        $this->assertCount(4, $imageRows);
        $this->assertSame([0, 1, 2, 3], $imageRows->pluck('sort_order')->map(fn ($value) => (int) $value)->all());
        foreach ($imageRows as $image) {
            $this->assertTrue(Storage::disk('local')->exists($image->image_path));
        }

        $this->getJson('/api/customer/v1/cars')->assertOk()
            ->assertJsonCount(4, 'data.0.images')
            ->assertJsonPath('data.0.images.0.url', fn ($url) => str_contains($url, '/api/customer/v1/cars/'));

        $this->actingAs($dealer)->post('/api/auth/car-dealer/cars', [
            ...$fields,
            'images' => [...$fourImages, UploadedFile::fake()->createWithContent('car-5.png', $png)],
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('images');
        $this->assertDatabaseCount('cars', 1);
        $this->assertDatabaseCount('car_images', 4);
    }

    public function test_car_is_bound_to_an_approved_owned_showroom_and_branch_list_isolated(): void
    {
        $dealer = $this->dealer();
        $otherDealer = $this->dealer('another-dealer@example.test');
        $showroomId = (int) DB::table('showrooms')->where('user_id', $dealer->id)->value('showroom_id');
        $otherShowroomId = (int) DB::table('showrooms')->where('user_id', $otherDealer->id)->value('showroom_id');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jh7sAAAAASUVORK5CYII=', true);
        $fields = [
            'manufacturer' => 'Branch maker', 'model' => 'Branch model', 'year' => 2024,
            'battery_kwh' => 72, 'range_km' => 400, 'connector' => 'CCS2', 'price' => 1000000,
            'condition' => 'new', 'mileage_km' => 0,
            'images' => [UploadedFile::fake()->createWithContent('branch.png', $png)],
        ];

        $this->actingAs($dealer)->post('/api/auth/car-dealer/cars', [
            ...$fields, 'showroom_id' => $otherShowroomId,
        ], ['Accept' => 'application/json'])->assertNotFound();
        $carId = $this->actingAs($dealer)->post('/api/auth/car-dealer/cars', [
            ...$fields, 'showroom_id' => $showroomId,
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('cars', [
            'car_id' => $carId, 'dealer_id' => $dealer->id, 'showroom_id' => $showroomId,
        ]);
        $this->actingAs($dealer)->getJson('/api/auth/car-dealer/cars?showroom_id='.$showroomId)
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $carId);
        $this->actingAs($dealer)->getJson('/api/auth/car-dealer/cars?showroom_id='.$otherShowroomId)
            ->assertNotFound();
    }

    public function test_car_cannot_be_added_to_a_showroom_pending_admin_review(): void
    {
        $dealer = $this->dealer();
        $pendingId = DB::table('showrooms')->insertGetId([
            'user_id' => $dealer->id, 'showroom_name' => 'Pending showroom', 'review_status' => 'pending', 'is_available' => true,
        ]);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jh7sAAAAASUVORK5CYII=', true);
        $this->actingAs($dealer)->post('/api/auth/car-dealer/cars', [
            'showroom_id' => $pendingId, 'manufacturer' => 'Maker', 'model' => 'Model',
            'year' => 2024, 'battery_kwh' => 72, 'range_km' => 400,
            'condition' => 'new', 'mileage_km' => 0,
            'connector' => 'CCS2', 'price' => 1000000,
            'images' => [UploadedFile::fake()->createWithContent('car.png', $png)],
        ], ['Accept' => 'application/json'])->assertNotFound();
        $this->assertDatabaseCount('cars', 0);
    }

    public function test_dealer_cannot_read_or_change_another_dealers_car(): void
    {
        $owner = $this->dealer();
        $other = $this->dealer('other@example.test');
        $model = DB::table('models')->insertGetId([
            'model_name' => 'Owner car', 'manufacturer_id' => DB::table('manufacturers')->insertGetId(['manufacturer_name' => 'Brand']),
            'manufacturing_year' => 2023, 'battery_capacity' => 60, 'range_km' => 300, 'charger_type' => 'CCS2',
        ]);
        $car = DB::table('cars')->insertGetId(['model_id' => $model, 'price' => 1000, 'car_status' => 'available', 'dealer_id' => $owner->id, 'review_status' => 'pending']);
        $this->actingAs($other)->getJson('/api/auth/car-dealer/cars/'.$car)->assertNotFound();
        $this->actingAs($other)->deleteJson('/api/auth/car-dealer/cars/'.$car)->assertNotFound();
        $this->assertDatabaseHas('cars', ['car_id' => $car, 'dealer_id' => $owner->id]);
    }

    public function test_car_images_require_authenticated_approved_dealer(): void
    {
        $pending = $this->dealer('pending@example.test', 'pending');
        $this->actingAs($pending)->getJson('/api/auth/car-dealer/cars')->assertForbidden()
            ->assertJsonPath('code', 'dealer_not_approved');
        $unverified = $this->dealer('unverified@example.test', 'approved', false);
        $this->actingAs($unverified)->getJson('/api/auth/car-dealer/cars')->assertForbidden()
            ->assertJsonPath('code', 'email_not_verified');
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/auth/car-dealer/cars')->assertUnauthorized();
    }

    public function test_update_publishes_immediately_and_delete_protects_existing_activity(): void
    {
        $dealer = $this->dealer();
        $showroomId = DB::table('showrooms')->where('user_id', $dealer->id)->value('showroom_id');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jh7sAAAAASUVORK5CYII=', true);
        $created = $this->actingAs($dealer)->post('/api/auth/car-dealer/cars', [
            'manufacturer' => 'Brand', 'model' => 'Model A', 'year' => 2024,
            'battery_kwh' => 70, 'range_km' => 400, 'connector' => 'CCS2',
            'condition' => 'new', 'mileage_km' => 0,
            'price' => 1000000, 'showroom_id' => $showroomId, 'images' => [UploadedFile::fake()->createWithContent('ev.png', $png)],
        ], ['Accept' => 'application/json'])->assertCreated();
        $carId = $created->json('data.id');
        $imagePath = DB::table('car_images')->where('car_id', $carId)->value('image_path');

        $this->actingAs($dealer)->postJson('/api/auth/car-dealer/cars/'.$carId, [
            'manufacturer' => 'Brand', 'model' => 'Model A', 'year' => 2024,
            'battery_kwh' => 70, 'range_km' => 410, 'connector' => 'CCS2',
            'condition' => 'used', 'mileage_km' => 22000,
            'price' => 1100000, 'car_status' => 'unavailable',
        ])->assertOk()->assertJsonPath('data.review_status', 'approved')
            ->assertJsonPath('data.range_km', 410)->assertJsonPath('data.status', 'unavailable')
            ->assertJsonPath('data.condition', 'used')->assertJsonPath('data.mileage_km', 22000);
        $this->actingAs($dealer)->getJson('/api/auth/car-dealer/cars/'.$carId)
            ->assertOk()->assertJsonPath('data.mileage_km', 22000);
        $this->getJson('/api/customer/v1/cars')->assertOk()
            ->assertJsonPath('data.0.car_status', 'unavailable')
            ->assertJsonPath('data.0.is_available', false);
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('car_images', 1);
        $this->assertTrue(Storage::disk('local')->exists($imagePath));

        DB::table('bookings')->insert(['car_id' => $carId]);
        $this->actingAs($dealer)->deleteJson('/api/auth/car-dealer/cars/'.$carId)
            ->assertStatus(409)->assertJsonPath('code', 'car_has_activity');
        $this->assertDatabaseHas('cars', ['car_id' => $carId]);
        DB::table('bookings')->where('car_id', $carId)->delete();
        $this->actingAs($dealer)->deleteJson('/api/auth/car-dealer/cars/'.$carId)->assertOk();
        $this->assertDatabaseMissing('cars', ['car_id' => $carId]);
        $this->assertFalse(Storage::disk('local')->exists($imagePath));
    }

    private function dealer(string $email = 'dealer@example.test', string $review = 'approved', bool $verified = true): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => 'Dealer', 'email' => $email, 'email_verified_at' => $verified ? now() : null,
            'password' => bcrypt('secret'), 'user_type' => 'car_dealer', 'status' => 'active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('car_dealers')->insert(['user_id' => $id]);
        DB::table('verified_users')->insert(['user_id' => $id, 'request_status' => $review]);
        DB::table('showrooms')->insert([
            'user_id' => $id, 'showroom_name' => 'Dealer showroom', 'review_status' => 'approved', 'is_available' => true,
        ]);
        return User::query()->findOrFail($id);
    }
}
