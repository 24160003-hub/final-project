<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class MySqlCarDealerCarsTest extends TestCase
{
    private string $testStorageRoot;
    private string $testViewRoot;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'mysql']);
        DB::purge('mysql');
        DB::setDefaultConnection('mysql');
        DB::connection('mysql')->beginTransaction();
        $this->testStorageRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ev-yemen-mysql-cars-'.getmypid().'-'.spl_object_id($this);
        File::ensureDirectoryExists($this->testStorageRoot);
        config(['filesystems.disks.local.root' => $this->testStorageRoot]);
        Storage::forgetDisk('local');
        $this->testViewRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ev-yemen-mysql-car-views-'.getmypid().'-'.spl_object_id($this);
        File::ensureDirectoryExists($this->testViewRoot);
        config(['view.compiled' => $this->testViewRoot, 'logging.default' => 'null']);
        app()->forgetInstance('blade.compiler');
    }

    protected function tearDown(): void
    {
        if (DB::connection('mysql')->transactionLevel() > 0) {
            DB::connection('mysql')->rollBack();
        }
        File::deleteDirectory($this->testStorageRoot);
        File::deleteDirectory($this->testViewRoot);
        Storage::forgetDisk('local');
        parent::tearDown();
    }

    public function test_mysql_car_photo_crud_is_owner_scoped_and_preserves_review_rules(): void
    {
        $dealer = User::query()->forceCreate([
            'name' => 'Temporary Car API Dealer',
            'email' => 'cars-'.bin2hex(random_bytes(8)).'@example.test',
            'phone' => '+9677'.random_int(10000000, 99999999),
            'user_type' => 'car_dealer', 'status' => 'active',
            'password' => 'TemporaryDealer@123', 'email_verified_at' => now(),
        ]);
        DB::table('verified_users')->insert(['user_id' => $dealer->id, 'request_status' => 'approved']);
        DB::table('car_dealers')->insert(['user_id' => $dealer->id]);
        $showroomId = DB::table('showrooms')->insertGetId([
            'showroom_name' => 'Temporary car test showroom', 'showroom_location' => 'Sanaa',
            'commercial_registration_number' => 'TEST-'.bin2hex(random_bytes(8)),
            'showroom_address' => 'Test address', 'user_id' => $dealer->id,
            'review_status' => 'approved', 'is_available' => true,
        ]);
        $admin = User::query()->forceCreate([
            'name' => 'Temporary Car Review Admin',
            'email' => 'car-admin-'.bin2hex(random_bytes(8)).'@example.test',
            'user_type' => 'admin', 'status' => 'active', 'password' => 'TemporaryAdmin@123',
            'email_verified_at' => now(),
        ]);
        DB::table('admins')->insert(['admin_id' => $admin->id, 'permission_level' => 'admin']);
        $token = $dealer->createToken('mysql-car-test')->plainTextToken;
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jh7sAAAAASUVORK5CYII=', true);

        $created = $this->withToken($token)->post('/api/auth/car-dealer/cars', [
            'manufacturer' => 'EV Test Brand', 'model' => 'EV Test Model', 'year' => 2025,
            'battery_kwh' => 68.5, 'range_km' => 420, 'connector' => 'CCS2',
            'price' => 18000000, 'car_status' => 'available', 'showroom_id' => $showroomId,
            'images' => [UploadedFile::fake()->createWithContent('car.png', $png)],
        ], ['Accept' => 'application/json'])->assertCreated()
            ->assertJsonPath('data.review_status', 'pending')
            ->assertJsonPath('data.range_km', 420);

        $carId = $created->json('data.id');
        $notificationId = DB::table('notifications')->where('notification_type', 'car_review')
            ->where('notification_title', 'طلب مراجعة سيارة #'.$carId)->value('notification_id');
        $this->assertNotNull($notificationId);
        $this->assertDatabaseHas('user_notifications', [
            'notification_id' => $notificationId,
            'user_id' => $admin->id,
        ], 'mysql');
        $this->actingAs($admin)->getJson(route('admin.activity-notifications.index'))
            ->assertOk()->assertJsonFragment([
                'type' => 'car_review',
                'title' => 'سيارة جديدة بانتظار المراجعة',
                'url' => route('admin.verification.services.show', ['type' => 'car', 'id' => $carId]),
            ]);
        Auth::forgetGuards();
        $imageId = DB::table('car_images')->where('car_id', $carId)->value('car_image_id');
        $path = DB::table('car_images')->where('car_image_id', $imageId)->value('image_path');
        $this->assertTrue(Storage::disk('local')->exists($path));
        $this->withToken($token)->getJson('/api/auth/car-dealer/cars')->assertOk()
            ->assertJsonPath('data.0.id', $carId);
        $this->withToken($token)->get('/api/auth/car-dealer/cars/'.$carId.'/images/'.$imageId)
            ->assertOk()->assertHeader('content-type', 'image/png');

        $this->actingAs($admin)->get('/admin/verification?status=pending&kind=service')
            ->assertOk()->assertSee('EV Test Brand EV Test Model')
            ->assertSee('Temporary Car API Dealer');
        $this->get('/admin/verification?status=pending&kind=car')
            ->assertOk()->assertSee('EV Test Brand EV Test Model')
            ->assertSee('سيارات وكلاء السيارات')->assertDontSee('MySQL Branch');
        $detailUrl = route('admin.verification.services.show', ['type' => 'car', 'id' => $carId]);
        $this->get($detailUrl)->assertOk()->assertSee('EV Test Brand')->assertSee('420 كم')
            ->assertSee(route('admin.service-reviews.cars.images.show', ['carId' => $carId, 'imageId' => $imageId], false))
            ->assertSee('src="data:image/png;base64,', false);
        $adminImageResponse = $this->get(route('admin.service-reviews.cars.images.show', ['carId' => $carId, 'imageId' => $imageId]))
            ->assertOk()->assertHeader('content-type', 'image/png');
        ob_start();
        $adminImageResponse->baseResponse->sendContent();
        $adminImageBytes = ob_get_clean();
        $this->assertSame(hash('sha256', Storage::disk('local')->get($path)), hash('sha256', $adminImageBytes));
        $this->patch(route('admin.verification.services.status', ['type' => 'car', 'id' => $carId]), [
            'status' => 'approved',
        ])->assertRedirect();
        $this->assertDatabaseHas('cars', ['car_id' => $carId, 'review_status' => 'approved'], 'mysql');
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/auth/car-dealer/cars/'.$carId)
            ->assertOk()->assertJsonPath('data.review_status', 'approved');

        $this->withToken($token)->postJson('/api/auth/car-dealer/cars/'.$carId, [
            'manufacturer' => 'EV Test Brand', 'model' => 'EV Test Model', 'year' => 2025,
            'battery_kwh' => 68.5, 'range_km' => 425, 'connector' => 'CCS2', 'price' => 18500000,
        ])->assertOk()->assertJsonPath('data.review_status', 'pending')
            ->assertJsonPath('data.range_km', 425);

        $oldImagePath = $path;
        $this->withToken($token)->post('/api/auth/car-dealer/cars/'.$carId, [
            'manufacturer' => 'EV Test Brand', 'model' => 'EV Test Model', 'year' => 2025,
            'battery_kwh' => 68.5, 'range_km' => 425, 'connector' => 'CCS2', 'price' => 18500000,
            'replace_images' => '1',
            'images' => [UploadedFile::fake()->createWithContent('car-replacement.png', $png)],
        ], ['Accept' => 'application/json'])->assertOk();
        $newImage = DB::table('car_images')->where('car_id', $carId)->orderByDesc('sort_order')->first();
        $this->assertNotSame($oldImagePath, $newImage->image_path);
        $this->assertSame(2, DB::table('car_images')->where('car_id', $carId)->count());
        $this->assertTrue(Storage::disk('local')->exists($oldImagePath));
        $path = $newImage->image_path;

        $this->actingAs($admin)->patch(route('admin.verification.services.status', ['type' => 'car', 'id' => $carId]), [
            'status' => 'rejected', 'rejection_reason' => 'وثائق المركبة غير مكتملة',
        ])->assertRedirect();
        $this->assertDatabaseHas('cars', [
            'car_id' => $carId, 'review_status' => 'rejected', 'rejection_reason' => 'وثائق المركبة غير مكتملة',
        ], 'mysql');
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/auth/car-dealer/cars/'.$carId)
            ->assertOk()->assertJsonPath('data.review_status', 'rejected');

        $this->withToken($token)->patchJson('/api/auth/car-dealer/cars/'.$carId.'/availability', [
            'car_status' => 'unavailable',
        ])->assertOk()->assertJsonPath('data.status', 'unavailable');
        $this->withToken($token)->deleteJson('/api/auth/car-dealer/cars/'.$carId)->assertOk();
        $this->assertDatabaseMissing('cars', ['car_id' => $carId], 'mysql');
        $this->assertSame(0, DB::table('car_images')->where('car_id', $carId)->count());
        $this->assertFalse(Storage::disk('local')->exists($path));
        $this->assertFalse(Storage::disk('local')->exists($oldImagePath));
    }

    public function test_existing_pending_mysql_car_is_rendered_with_its_real_admin_image(): void
    {
        $car = DB::table('cars')
            ->where('review_status', 'pending')
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('car_images')->whereColumn('car_images.car_id', 'cars.car_id'))
            ->orderByDesc('car_id')->first(['car_id']);
        if (! $car) {
            $this->markTestSkipped('No real pending car with a stored image is available in this development database.');
        }

        config(['filesystems.disks.local.root' => storage_path('app/private')]);
        Storage::forgetDisk('local');
        $image = DB::table('car_images')->where('car_id', $car->car_id)->orderBy('sort_order')->first();
        if (! Storage::disk('local')->exists($image->image_path)) {
            $this->markTestSkipped('The pending car image file is not present on the local private disk.');
        }
        $imageDetails = @getimagesize(Storage::disk('local')->path($image->image_path));
        if (! is_array($imageDetails) || ! isset($imageDetails['mime'])) {
            $this->markTestSkipped('The pending car image is not a valid image file.');
        }

        $admin = User::query()->forceCreate([
            'name' => 'Temporary Existing Car Review Admin',
            'email' => 'existing-car-admin-'.bin2hex(random_bytes(8)).'@example.test',
            'user_type' => 'admin', 'status' => 'active', 'password' => 'TemporaryAdmin@123',
            'email_verified_at' => now(),
        ]);
        DB::table('admins')->insert(['admin_id' => $admin->id, 'permission_level' => 'admin']);

        $this->actingAs($admin)->get('/admin/verification?status=pending&kind=car')
            ->assertOk()->assertSee('car:'.$car->car_id);
        $imageUrl = route('admin.service-reviews.cars.images.show', [
            'carId' => $car->car_id,
            'imageId' => $image->car_image_id,
        ]);
        $this->get(route('admin.verification.services.show', ['type' => 'car', 'id' => $car->car_id]))
            ->assertOk()->assertSee(route('admin.service-reviews.cars.images.show', [
                'carId' => $car->car_id,
                'imageId' => $image->car_image_id,
            ], false))->assertSee('src="data:image/jpeg;base64,', false);
        $response = $this->get($imageUrl)->assertOk()->assertHeader('content-type', $imageDetails['mime']);
        ob_start();
        $response->baseResponse->sendContent();
        $bytes = ob_get_clean();
        $this->assertSame(
            hash('sha256', Storage::disk('local')->get($image->image_path)),
            hash('sha256', $bytes)
        );
    }

    public function test_admin_review_gallery_renders_all_four_uploaded_car_images(): void
    {
        $dealer = User::query()->forceCreate([
            'name' => 'Temporary Four Photo Dealer',
            'email' => 'four-photos-'.bin2hex(random_bytes(8)).'@example.test',
            'user_type' => 'car_dealer', 'status' => 'active',
            'password' => 'TemporaryDealer@123', 'email_verified_at' => now(),
        ]);
        DB::table('verified_users')->insert(['user_id' => $dealer->id, 'request_status' => 'approved']);
        DB::table('car_dealers')->insert(['user_id' => $dealer->id]);
        $showroomId = DB::table('showrooms')->insertGetId([
            'showroom_name' => 'Temporary gallery showroom', 'showroom_location' => 'Sanaa',
            'commercial_registration_number' => 'TEST-'.bin2hex(random_bytes(8)),
            'showroom_address' => 'Test address', 'user_id' => $dealer->id,
            'review_status' => 'approved', 'is_available' => true,
        ]);
        $admin = User::query()->forceCreate([
            'name' => 'Temporary Four Photo Admin',
            'email' => 'four-photos-admin-'.bin2hex(random_bytes(8)).'@example.test',
            'user_type' => 'admin', 'status' => 'active', 'password' => 'TemporaryAdmin@123',
            'email_verified_at' => now(),
        ]);
        DB::table('admins')->insert(['admin_id' => $admin->id, 'permission_level' => 'admin']);
        $token = $dealer->createToken('mysql-four-photo-test')->plainTextToken;
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jh7sAAAAASUVORK5CYII=', true);
        $images = [];
        for ($index = 1; $index <= 4; $index++) {
            $images[] = UploadedFile::fake()->createWithContent('four-'.$index.'.png', $png);
        }

        $created = $this->withToken($token)->post('/api/auth/car-dealer/cars', [
            'manufacturer' => 'Four Photo Brand', 'model' => 'Gallery', 'year' => 2025,
            'battery_kwh' => 60, 'range_km' => 350, 'connector' => 'CCS2',
            'price' => 15000000, 'showroom_id' => $showroomId, 'images' => $images,
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonCount(4, 'data.images');

        $carId = $created->json('data.id');
        $this->assertSame(4, DB::table('car_images')->where('car_id', $carId)->count());
        $html = $this->actingAs($admin)
            ->get(route('admin.verification.services.show', ['type' => 'car', 'id' => $carId]))
            ->assertOk()->getContent();
        $this->assertSame(4, substr_count($html, 'src="data:image/png;base64,'));
    }

    public function test_real_approved_dealer_can_submit_and_admin_can_review_without_persisting_test_data(): void
    {
        $dealerId = DB::table('users')
            ->join('car_dealers', 'car_dealers.user_id', '=', 'users.id')
            ->join('verified_users', 'verified_users.user_id', '=', 'users.id')
            ->where('users.user_type', 'car_dealer')
            ->where('users.status', 'active')
            ->whereNotNull('users.email_verified_at')
            ->where('verified_users.request_status', 'approved')
            ->value('users.id');
        if (! $dealerId) {
            $this->markTestSkipped('No eligible real car dealer account is available in this development database.');
        }
        $dealer = User::query()->findOrFail($dealerId);
        $showroomId = DB::table('showrooms')->where('user_id', $dealerId)
            ->where('review_status', 'approved')->value('showroom_id');
        if (! $showroomId) {
            $this->markTestSkipped('No approved showroom is available for the real dealer.');
        }
        $admin = User::query()->forceCreate([
            'name' => 'Temporary Real Dealer Review Admin',
            'email' => 'real-dealer-review-admin-'.bin2hex(random_bytes(8)).'@example.test',
            'user_type' => 'admin', 'status' => 'active', 'password' => 'TemporaryAdmin@123',
            'email_verified_at' => now(),
        ]);
        DB::table('admins')->insert(['admin_id' => $admin->id, 'permission_level' => 'admin']);
        $token = $dealer->createToken('transactional-car-review-test')->plainTextToken;
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jh7sAAAAASUVORK5CYII=', true);

        $created = $this->withToken($token)->post('/api/auth/car-dealer/cars', [
            'manufacturer' => 'Transactional Review Brand', 'model' => 'Transactional Review Model',
            'year' => 2025, 'battery_kwh' => 64, 'range_km' => 390,
            'connector' => 'CCS2', 'price' => 17000000, 'showroom_id' => $showroomId,
            'images' => [UploadedFile::fake()->createWithContent('transactional-car.png', $png)],
        ], ['Accept' => 'application/json'])->assertCreated()
            ->assertJsonPath('data.review_status', 'pending');

        $carId = $created->json('data.id');
        $imageId = DB::table('car_images')->where('car_id', $carId)->value('car_image_id');
        $imagePath = DB::table('car_images')->where('car_image_id', $imageId)->value('image_path');
        $this->assertDatabaseHas('cars', ['car_id' => $carId, 'dealer_id' => $dealerId, 'review_status' => 'pending'], 'mysql');

        $notificationId = DB::table('notifications')
            ->where('notification_type', 'car_review')
            ->where('notification_title', 'طلب مراجعة سيارة #'.$carId)
            ->value('notification_id');
        $this->assertNotNull($notificationId);
        $this->assertDatabaseHas('user_notifications', [
            'notification_id' => $notificationId,
            'user_id' => $admin->id,
        ], 'mysql');
        $this->actingAs($admin)->getJson(route('admin.activity-notifications.index'))
            ->assertOk()->assertJsonFragment([
                'type' => 'car_review',
                'title' => 'سيارة جديدة بانتظار المراجعة',
                'url' => route('admin.verification.services.show', ['type' => 'car', 'id' => $carId]),
            ]);
        $this->actingAs($admin)->get('/admin/verification?status=pending&kind=car')
            ->assertOk()->assertSee('car:'.$carId)->assertSee('Transactional Review Brand Transactional Review Model');
        $adminImageUrl = route('admin.service-reviews.cars.images.show', ['carId' => $carId, 'imageId' => $imageId]);
        $this->get(route('admin.verification.services.show', ['type' => 'car', 'id' => $carId]))
            ->assertOk()->assertSee(route('admin.service-reviews.cars.images.show', ['carId' => $carId, 'imageId' => $imageId], false));
        $fileResponse = $this->get($adminImageUrl)->assertOk()->assertHeader('content-type', 'image/png');
        ob_start();
        $fileResponse->baseResponse->sendContent();
        $responseBytes = ob_get_clean();
        $this->assertSame(hash('sha256', Storage::disk('local')->get($imagePath)), hash('sha256', $responseBytes));
    }
}
