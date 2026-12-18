<?php

namespace Tests\Feature;

use App\Models\CarDealer;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CarDealerAccountApiTest extends TestCase
{
    private string $testStorageRoot;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
            'foreign_key_constraints' => false,
        ]]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        $this->testStorageRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ev-yemen-dealer-account-tests-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($this->testStorageRoot);
        config(['filesystems.disks.local.root' => $this->testStorageRoot]);
        Storage::forgetDisk('local');
        Schema::create('users', function (Blueprint $table): void {
            $table->id(); $table->string('name'); $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable(); $table->string('password');
            $table->string('phone')->nullable(); $table->string('user_type')->default('customer');
            $table->string('status')->default('active'); $table->timestamps();
        });
        Schema::create('verified_users', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary(); $table->string('request_status');
            $table->text('rejection_reason')->nullable(); $table->timestamp('reviewed_at')->nullable();
        });
        Schema::create('car_dealers', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary(); $table->json('notification_preferences')->nullable();
            $table->boolean('is_available')->default(true);
        });
        Schema::create('showrooms', function (Blueprint $table): void {
            $table->id('showroom_id'); $table->string('showroom_name'); $table->string('showroom_location');
            $table->string('commercial_registration_number')->unique(); $table->string('showroom_address');
            $table->unsignedBigInteger('user_id'); $table->string('review_status')->default('pending');
            $table->text('rejection_reason')->nullable(); $table->timestamp('reviewed_at')->nullable();
            $table->string('showroom_phone')->nullable(); $table->string('license_number')->nullable();
            $table->decimal('latitude', 10, 7)->nullable(); $table->decimal('longitude', 10, 7)->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('is_available')->default(true);
        });
        Schema::create('showroom_documents', function (Blueprint $table): void {
            $table->id('showroom_document_id'); $table->unsignedBigInteger('showroom_id');
            $table->string('document_type'); $table->string('file_path'); $table->string('original_name')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->id('notification_id'); $table->text('content'); $table->string('notification_title');
            $table->string('notification_type'); $table->dateTime('notification_time');
        });
        Schema::create('admins', function (Blueprint $table): void {
            $table->unsignedBigInteger('admin_id')->primary();
        });
        Schema::create('user_notifications', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id'); $table->unsignedBigInteger('notification_id');
        });
        Schema::create('documents', function (Blueprint $table): void {
            $table->id('document_id'); $table->string('document_type'); $table->string('document_link');
            $table->string('original_name')->nullable(); $table->date('submission_date')->nullable();
            $table->unsignedBigInteger('user_id');
        });
        Schema::create('customers', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary();
        });
        Schema::create('manufacturers', function (Blueprint $table): void {
            $table->id('manufacturer_id'); $table->string('manufacturer_name');
        });
        Schema::create('models', function (Blueprint $table): void {
            $table->id('model_id'); $table->string('model_name'); $table->unsignedBigInteger('manufacturer_id');
        });
        Schema::create('cars', function (Blueprint $table): void {
            $table->id('car_id'); $table->unsignedBigInteger('model_id'); $table->unsignedBigInteger('dealer_id');
        });
        Schema::create('ratings', function (Blueprint $table): void {
            $table->id('rating_id'); $table->string('rating_type'); $table->unsignedTinyInteger('number_of_stars');
            $table->date('rating_date'); $table->text('comment')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable(); $table->unsignedBigInteger('reviewer_user_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable(); $table->unsignedBigInteger('service_provider_id')->nullable();
            $table->unsignedBigInteger('station_id')->nullable();
        });
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->testStorageRoot);
        Storage::forgetDisk('local');
        parent::tearDown();
    }

    private function approvedDealer(string $email = 'dealer@example.test', string $registration = 'CR-100'): User
    {
        $user = User::query()->create([
            'name' => 'Dealer account', 'email' => $email,
            'password' => 'secret',
            'phone' => '+967777123456', 'status' => 'active',
        ]);
        $user->forceFill(['user_type' => 'car_dealer', 'email_verified_at' => now()])->save();
        DB::table('verified_users')->insert(['user_id' => $user->id, 'request_status' => 'approved']);
        CarDealer::query()->create(['user_id' => $user->id]);
        DB::table('showrooms')->insert([
            'showroom_name' => 'Dealer showroom', 'showroom_location' => 'Sanaa',
            'commercial_registration_number' => $registration, 'showroom_address' => 'Street 1',
            'user_id' => $user->id, 'review_status' => 'approved',
            'is_available' => true,
        ]);
        return $user;
    }

    public function test_dealer_can_read_and_update_own_profile_and_submit_owned_showrooms_for_review(): void
    {
        $dealer = $this->approvedDealer();
        $admin = User::query()->create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret']);
        DB::table('admins')->insert(['admin_id' => $admin->id]);
        $this->actingAs($dealer)->getJson('/api/auth/car-dealer/profile')->assertOk()
            ->assertJsonPath('data.user.role', 'car_dealer')
            ->assertJsonPath('data.showroom.name', 'Dealer showroom');

        $this->actingAs($dealer)->patchJson('/api/auth/car-dealer/profile', [
            'name' => 'Updated dealer', 'showroom_name' => 'Updated showroom',
            'commercial_registration_number' => 'CR-100', 'showroom_location' => 'Aden',
            'showroom_address' => 'New street',
        ])->assertOk()->assertJsonPath('data.showroom.name', 'Updated showroom');
        $this->assertDatabaseHas('showrooms', [
            'user_id' => $dealer->id, 'review_status' => 'pending',
            'showroom_name' => 'Updated showroom',
        ]);
        $this->actingAs($dealer)->deleteJson('/api/auth/car-dealer/showrooms/1')->assertStatus(409);

        $created = $this->actingAs($dealer)->postJson('/api/auth/car-dealer/showrooms', [
            'showroom_name' => 'Second branch', 'commercial_registration_number' => 'CR-200',
            'showroom_location' => 'Taiz', 'showroom_address' => 'Main road',
        ])->assertCreated()->assertJsonPath('data.review_status', 'pending');
        $id = $created->json('data.id');
        $this->assertDatabaseHas('notifications', [
            'notification_type' => 'showroom_review',
            'notification_title' => 'طلب مراجعة معرض #'.$id,
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $admin->id,
            'notification_id' => DB::table('notifications')->where('notification_type', 'showroom_review')->value('notification_id'),
        ]);
        $this->actingAs($dealer)->patchJson('/api/auth/car-dealer/showrooms/'.$id, [
            'showroom_name' => 'Second branch updated',
        ])->assertOk()->assertJsonPath('data.review_status', 'pending');

        $this->actingAs($dealer)->deleteJson('/api/auth/car-dealer/showrooms/'.$id)->assertOk();
    }

    public function test_dealer_notification_preferences_persist_and_notifications_are_account_scoped(): void
    {
        $dealer = $this->approvedDealer();
        $other = User::query()->create([
            'name' => 'Other', 'email' => 'other@example.test', 'password' => 'secret',
            'user_type' => 'customer', 'status' => 'active',
        ]);
        DB::table('notifications')->insert([
            ['notification_id' => 1, 'content' => 'new booking', 'notification_title' => 'Booking', 'notification_type' => 'booking', 'notification_time' => now()],
            ['notification_id' => 2, 'content' => 'other', 'notification_title' => 'Other', 'notification_type' => 'booking', 'notification_time' => now()],
        ]);
        DB::table('user_notifications')->insert([
            ['user_id' => $dealer->id, 'notification_id' => 1],
            ['user_id' => $other->id, 'notification_id' => 2],
        ]);
        $this->actingAs($dealer)->patchJson('/api/auth/car-dealer/settings', [
            'notification_preferences' => ['orders' => false],
        ])->assertOk()->assertJsonPath('data.notification_preferences.orders', false);
        $this->assertDatabaseHas('car_dealers', ['user_id' => $dealer->id]);
        $this->actingAs($dealer)->getJson('/api/auth/car-dealer/notifications')->assertOk()
            ->assertJsonCount(0, 'data.notifications');
        $this->actingAs($dealer)->patchJson('/api/auth/car-dealer/settings', [
            'notification_preferences' => ['orders' => true],
        ])->assertOk();
        $this->actingAs($dealer)->getJson('/api/auth/car-dealer/notifications')->assertOk()
            ->assertJsonCount(1, 'data.notifications')->assertJsonPath('data.notifications.0.id', 1);
    }

    public function test_showroom_branch_uploads_are_stored_and_scoped_to_their_owner(): void
    {
        Storage::fake('local');
        $dealer = $this->approvedDealer();
        $otherDealer = $this->approvedDealer('other-showroom@example.test', 'CR-OTHER');

        $response = $this->actingAs($dealer)->post('/api/auth/car-dealer/showrooms', [
            'showroom_name' => 'Documented Branch',
            'commercial_registration_number' => 'CR-DOC-1',
            'showroom_location' => 'Sanaa',
            'showroom_address' => 'Street 2',
            'showroom_phone' => '+967777123456',
            'license_number' => 'LIC-1',
            'latitude' => '15.3694',
            'longitude' => '44.1910',
            'image' => UploadedFile::fake()->createWithContent(
                'branch.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC'),
            ),
            'documents' => [
                'identity' => UploadedFile::fake()->create('identity.pdf', 20, 'application/pdf'),
                'commercial_register' => UploadedFile::fake()->create('register.pdf', 20, 'application/pdf'),
                'activity_license' => UploadedFile::fake()->create('license.pdf', 20, 'application/pdf'),
                'premises_proof' => UploadedFile::fake()->create('premises.pdf', 20, 'application/pdf'),
            ],
        ])->assertCreated()->assertJsonPath('data.review_status', 'pending');

        $showroomId = $response->json('data.id');
        $this->assertDatabaseHas('showrooms', [
            'showroom_id' => $showroomId,
            'user_id' => $dealer->id,
            'showroom_phone' => '+967777123456',
            'license_number' => 'LIC-1',
        ]);
        $imagePath = DB::table('showrooms')->where('showroom_id', $showroomId)->value('image_path');
        Storage::disk('local')->assertExists($imagePath);
        $this->assertDatabaseCount('showroom_documents', 4);
        $document = DB::table('showroom_documents')->where('showroom_id', $showroomId)->first();
        Storage::disk('local')->assertExists($document->file_path);

        $this->actingAs($otherDealer)
            ->getJson('/api/auth/car-dealer/showrooms/'.$showroomId.'/documents/'.$document->showroom_document_id)
            ->assertNotFound();
        $this->actingAs($dealer)
            ->get('/api/auth/car-dealer/showrooms/'.$showroomId.'/documents/'.$document->showroom_document_id)
            ->assertOk();
    }

    public function test_registration_document_photo_is_fallback_for_owned_showrooms_without_an_image(): void
    {
        $dealer = $this->approvedDealer();
        DB::table('showrooms')->insert([
            'showroom_name' => 'Second legacy showroom',
            'showroom_location' => 'Aden',
            'commercial_registration_number' => 'CR-SECOND',
            'showroom_address' => 'Second street',
            'user_id' => $dealer->id,
            'review_status' => 'approved',
            'is_available' => true,
        ]);
        $showroomId = (int) DB::table('showrooms')
            ->where('user_id', $dealer->id)
            ->orderByDesc('showroom_id')
            ->value('showroom_id');
        $path = 'dealer-verification/'.$dealer->id.'/showroom.png';
        $bytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC',
            true,
        );
        Storage::disk('local')->put($path, $bytes);
        DB::table('documents')->insert([
            'document_type' => 'showroom_image',
            'document_link' => $path,
            'original_name' => 'showroom.png',
            'submission_date' => now()->toDateString(),
            'user_id' => $dealer->id,
        ]);

        $this->actingAs($dealer)->getJson('/api/auth/car-dealer/showrooms')
            ->assertOk()
            ->assertJsonPath('data.showrooms.1.image_available', true)
            ->assertJsonPath(
                'data.showrooms.1.image_endpoint',
                'auth/car-dealer/showrooms/'.$showroomId.'/image',
            );

        $imageResponse = $this->actingAs($dealer)
            ->get('/api/auth/car-dealer/showrooms/'.$showroomId.'/image')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $responsePath = $imageResponse->baseResponse->getFile()->getPathname();
        $this->assertSame($bytes, file_get_contents($responsePath));
    }

    public function test_unapproved_dealer_cannot_access_account_management_api(): void
    {
        $dealer = $this->approvedDealer();
        DB::table('verified_users')->where('user_id', $dealer->id)->update(['request_status' => 'pending']);
        $this->actingAs($dealer)->getJson('/api/auth/car-dealer/showrooms')->assertForbidden();
    }

    public function test_dealer_availability_is_persisted_and_publicly_visible_only_for_approved_showrooms(): void
    {
        $dealer = $this->approvedDealer();

        $this->actingAs($dealer)->getJson('/api/auth/car-dealer/settings')->assertOk()
            ->assertJsonPath('data.is_available', true);
        $this->actingAs($dealer)->patchJson('/api/auth/car-dealer/settings', [
            'is_available' => false,
        ])->assertOk()->assertJsonPath('data.is_available', false);
        $this->assertDatabaseHas('car_dealers', [
            'user_id' => $dealer->id,
            'is_available' => 0,
        ]);

        $showroomId = DB::table('showrooms')->where('user_id', $dealer->id)->value('showroom_id');
        $this->actingAs($dealer)->patchJson('/api/auth/car-dealer/showrooms/'.$showroomId.'/availability', [
            'is_available' => false,
        ])->assertOk()->assertJsonPath('data.is_available', false);
        $this->getJson('/api/car-dealers/availability?showroom_name=Dealer%20showroom')
            ->assertOk()->assertJsonPath('data.available', false);
        DB::table('showrooms')->where('user_id', $dealer->id)->update(['review_status' => 'pending']);
        $this->getJson('/api/car-dealers/availability?showroom_name=Dealer%20showroom')
            ->assertOk()->assertJsonPath('data.available', null);
    }

    public function test_dealer_ratings_include_only_customer_reviews_for_owned_cars_and_platform_rating_uses_session_identity(): void
    {
        $dealer = $this->approvedDealer();
        $otherDealer = $this->approvedDealer('otherdealer@example.test', 'CR-200');
        $customer = User::query()->create(['name' => 'Customer Name', 'email' => 'customer@example.test', 'password' => 'secret']);
        DB::table('customers')->insert(['user_id' => $customer->id]);
        $manufacturerId = DB::table('manufacturers')->insertGetId(['manufacturer_name' => 'EV Maker']);
        $modelId = DB::table('models')->insertGetId(['model_name' => 'Model X', 'manufacturer_id' => $manufacturerId]);
        $ownedCar = DB::table('cars')->insertGetId(['model_id' => $modelId, 'dealer_id' => $dealer->id]);
        $otherCar = DB::table('cars')->insertGetId(['model_id' => $modelId, 'dealer_id' => $otherDealer->id]);
        DB::table('ratings')->insert([
            ['rating_type' => 'car', 'number_of_stars' => 5, 'rating_date' => now()->toDateString(), 'comment' => 'Great', 'customer_id' => $customer->id, 'car_id' => $ownedCar],
            ['rating_type' => 'car', 'number_of_stars' => 1, 'rating_date' => now()->toDateString(), 'comment' => 'Other dealer', 'customer_id' => $customer->id, 'car_id' => $otherCar],
        ]);

        $this->actingAs($dealer)->getJson('/api/auth/car-dealer/ratings')->assertOk()
            ->assertJsonPath('data.count', 1)
            ->assertJsonPath('data.ratings.0.name', 'Customer Name')
            ->assertJsonPath('data.ratings.0.vehicle', 'EV Maker Model X')
            ->assertJsonPath('data.ratings.0.stars', 5);

        $this->actingAs($dealer)->postJson('/api/auth/car-dealer/ratings/platform', [
            'number_of_stars' => 4, 'comment' => 'تجربة جيدة', 'reviewer_user_id' => $otherDealer->id,
        ])->assertCreated();
        $this->assertDatabaseHas('ratings', [
            'rating_type' => 'platform', 'reviewer_user_id' => $dealer->id,
            'number_of_stars' => 4, 'customer_id' => null,
        ]);
    }
}
