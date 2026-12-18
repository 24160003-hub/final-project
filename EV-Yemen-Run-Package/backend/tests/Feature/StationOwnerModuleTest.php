<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Rating;
use App\Models\Station;
use App\Models\StationDocument;
use App\Models\StationOwner;
use App\Models\User;
use App\Models\VerifiedUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Mail\Mailable;
use Tests\TestCase;

class StationOwnerModuleTest extends TestCase
{
    use WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'filesystems.default' => 'public']);
        DB::purge('sqlite');
        Storage::fake('public');
        $this->schema();
    }

    public function test_station_owner_login_normalizes_email_and_rejects_bad_credentials(): void
    {
        $user = $this->makeUser('station_owner');
        $user->forceFill(['email' => 'owner.login@example.test'])->save();
        VerifiedUser::query()->create(['user_id' => $user->id, 'request_status' => 'pending']);
        StationOwner::query()->create(['user_id' => $user->id, 'facility_name' => 'Facility', 'city' => 'Aden', 'address' => 'Address', 'latitude' => 12.8, 'longitude' => 45]);

        $this->postJson('/api/station-owner/v1/auth/login', [
            'identifier' => 'owner.login@example.test', 'password' => 'password123',
        ])->assertForbidden()->assertJsonPath('code', 'email_not_verified');
        $this->assertDatabaseCount('personal_access_tokens', 0);
        VerifiedUser::query()->where('user_id', $user->id)->update(['request_status' => 'approved']);

        $login = $this->postJson('/api/station-owner/v1/auth/login', [
            'identifier' => '  OWNER.Login@Example.Test ', 'password' => 'password123',
        ])->assertOk()->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.token_type', 'Bearer');
        $token = $login->json('data.token');
        $this->assertNotEmpty($token);
        $this->assertNull($user->fresh()->email_verified_at);
        $this->withBearer($token)->getJson('/api/station-owner/v1/profile')->assertOk();
        $this->withBearer($token)->getJson('/api/station-owner/v1/dashboard')->assertOk();
        $this->withBearer($token)->getJson('/api/station-owner/v1/stations')->assertOk();
        $this->withBearer($token)->getJson('/api/station-owner/v1/reviews')->assertOk();
        $this->withBearer($token)->getJson('/api/station-owner/v1/notifications')->assertOk();
        $this->withBearer($token)->getJson('/api/station-owner/v1/branches')->assertOk();

        $this->postJson('/api/station-owner/v1/auth/login', [
            'identifier' => 'owner.login@example.test', 'password' => 'wrong-password',
        ])->assertUnauthorized()->assertJsonPath('code', 'invalid_credentials');

        $this->postJson('/api/station-owner/v1/auth/login', [
            'identifier' => 'missing@example.test', 'password' => 'password123',
        ])->assertUnauthorized()->assertJsonPath('code', 'invalid_credentials');
    }

    public function test_registration_login_application_status_and_uploaded_documents(): void
    {
        Mail::fake();
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('status'));

        $response = $this->post('/api/station-owner/v1/auth/register', [
            'name' => 'Owner One', 'email' => 'owner-one@example.test', 'phone' => '771234501',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'facility_name' => 'North Charge', 'facility_type' => 'EV station', 'city' => 'Aden',
            'address' => 'Main street', 'commercial_register' => 'CR-101', 'latitude' => '12.8', 'longitude' => '45.0',
            'opening_time' => '07:30', 'closing_time' => '23:00',
            'facility_image' => $this->fakeImage('facility.jpg'),
            'documents' => [
                'identity' => $this->fakeImage('identity.jpg'),
                'commercial_register' => $this->fakeImage('register.jpg'),
                'activity_license' => $this->fakeImage('license.jpg'),
                'premises_proof' => $this->fakeImage('site.jpg'),
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.email_verified', false)
            ->assertJsonPath('data.verification_email_sent', true)
            ->assertJsonPath('data.application_status.status', 'pending')
            ->assertJsonPath('data.station.station_name', 'North Charge')
            ->assertJsonPath('data.station.city', 'Aden')
            ->assertJsonPath('data.station.review_status', 'pending')
            ->assertJsonPath('data.station.documents.0.review_status', 'pending');
        $token = $response->json('data.token');
        $ownerId = $response->json('data.user.id');
        $this->assertNull($token);
        Mail::assertSent(Mailable::class, fn (Mailable $mail) => $mail->hasTo('owner-one@example.test') && str_contains($mail->render(), 'تأكيد البريد الإلكتروني'));
        $this->assertDatabaseHas('station_owners', ['user_id' => $ownerId, 'facility_name' => 'North Charge']);
        $this->assertDatabaseHas('stations', [
            'owner_id' => $ownerId,
            'station_name' => 'North Charge',
            'city' => 'Aden',
            'address' => 'Main street',
            'review_status' => 'pending',
        ]);
        $this->assertDatabaseCount('documents', 4);
        $this->assertDatabaseCount('station_documents', 4);
        $this->assertDatabaseCount('stations', 1);
        Storage::disk('public')->assertExists('station-owners/facilities/' . basename($response->json('data.application_status.facility.facility_image')));

        $this->postJson('/api/station-owner/v1/auth/login', ['identifier' => '771234501', 'password' => 'password123'])
            ->assertForbidden()->assertJsonPath('message', 'أكد بريدك الإلكتروني من رابط التأكيد قبل تسجيل الدخول.');

        $verificationUrl = URL::temporarySignedRoute('station-owner.email.verify', now()->addMinutes(60), [
            'id' => $ownerId,
            'hash' => sha1('owner-one@example.test'),
        ]);
        $this->get($verificationUrl)->assertOk()->assertSee('تم تأكيد البريد الإلكتروني');
        $this->assertNotNull(User::findOrFail($ownerId)->email_verified_at);
        $login = $this->postJson('/api/station-owner/v1/auth/login', ['identifier' => '771234501', 'password' => 'password123'])
            ->assertOk();
        $token = $login->json('data.token');
        $this->assertNotEmpty($token);

        $this->withBearer($token)->getJson('/api/station-owner/v1/application-status')
            ->assertOk()->assertJsonPath('data.status', 'pending')->assertJsonCount(4, 'data.documents');
        $this->withBearer($token)->getJson('/api/station-owner/v1/stations')
            ->assertOk()->assertJsonPath('data.0.review_status', 'pending');
        $this->postJson('/api/station-owner/v1/auth/login', ['identifier' => '771234501', 'password' => 'password123'])
            ->assertOk()->assertJsonPath('data.application_status.status', 'pending');
    }

    public function test_station_and_charger_crud_are_owner_scoped_and_customer_sees_tariff(): void
    {
        [$owner, $token] = $this->makeOwner('approved');
        $this->withBearer($token)->post('/api/station-owner/v1/stations', $this->stationPayload() + [
            'station_image' => $this->fakeImage('station-image.jpg'),
            'station_documents' => ['commercial_register' => UploadedFile::fake()->create('station.pdf', 100, 'application/pdf')],
        ])->assertCreated()
            ->assertJsonPath('data.station_name', 'Aden EV Station')
            ->assertJsonPath('data.review_status', 'pending')
            ->assertJsonCount(1, 'data.documents');
        $stationId = (int) Station::query()->value('station_id');

        $this->withBearer($token)->postJson("/api/station-owner/v1/stations/$stationId/chargers", [
            'charger_code' => 'BAY-01', 'charger_type' => 'CCS2', 'charger_capacity' => 120,
            'price_per_kwh' => 185.5, 'tariff_currency' => 'SAR', 'charger_status' => 'available',
        ])->assertCreated()->assertJsonPath('data.charger_code', 'BAY-01');
        $this->assertDatabaseHas('stations', ['station_id' => $stationId, 'charger_count' => 1]);
        $this->withBearer($token)->getJson('/api/station-owner/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.station_counts.total', 1)
            ->assertJsonPath('data.station_counts.pending', 1)
            ->assertJsonPath('data.charger_counts.available', 1)
            ->assertJsonPath('data.total_chargers_count', 1);

        DB::table('stations')->where('station_id', $stationId)->update(['review_status' => 'approved']);
        $customerStation = $this->getJson("/api/customer/v1/stations/$stationId")
            ->assertOk()
            ->assertJsonPath('data.city', 'Aden')
            ->assertJsonPath('data.contact_number', '771234500')
            ->assertJsonPath('data.station_status', 'open')
            ->assertJsonPath('data.chargers.0.charger_type', 'CCS2')
            ->assertJsonPath('data.chargers.0.charger_capacity', '120.00')
            ->assertJsonPath('data.chargers.0.charger_status', 'available')
            ->assertJsonPath('data.chargers.0.price_per_kwh', '185.50')
            ->assertJsonPath('data.chargers.0.tariff_currency', 'SAR');
        $this->assertStringContainsString('/storage/station-owners/', (string) $customerStation->json('data.station_image_url'));
        $this->getJson('/api/customer/v1/stations?city=Aden')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/customer/v1/stations?city=Taiz')->assertOk()->assertJsonCount(0, 'data');

        [, $otherToken] = $this->makeOwner('approved');
        $this->withBearer($otherToken)->putJson("/api/station-owner/v1/stations/$stationId", ['station_name' => 'Intrusion'])
            ->assertNotFound();
        $this->withBearer($otherToken)->deleteJson("/api/station-owner/v1/stations/$stationId/chargers/1")
            ->assertNotFound();

        $this->withBearer($token)->deleteJson("/api/station-owner/v1/stations/$stationId/chargers/1")->assertOk();
        $this->assertDatabaseHas('stations', ['station_id' => $stationId, 'charger_count' => 0]);
        $this->assertDatabaseHas('users', ['id' => $owner->id, 'user_type' => 'station_owner']);
    }

    public function test_charger_tariff_currency_is_saved_and_returned_to_customers(): void
    {
        [$owner, $token] = $this->makeOwner('approved');
        $station = $this->makeStation($owner->id, 'approved');

        $this->withBearer($token)->postJson("/api/station-owner/v1/stations/{$station->station_id}/chargers", [
            'charger_code' => 'SAR-BAY',
            'charger_type' => 'CCS2',
            'charger_capacity' => 90,
            'price_per_kwh' => 2.5,
            'tariff_currency' => 'SAR',
            'charger_status' => 'available',
        ])->assertCreated()->assertJsonPath('data.tariff_currency', 'SAR');

        $this->getJson("/api/customer/v1/stations/{$station->station_id}")
            ->assertOk()->assertJsonPath('data.chargers.0.price_per_kwh', '2.50')
            ->assertJsonPath('data.chargers.0.tariff_currency', 'SAR');
    }

    public function test_station_document_submission_and_admin_review_follow_four_state_lifecycle(): void
    {
        [$owner, $token] = $this->makeOwner('approved');
        $response = $this->withBearer($token)->postJson('/api/station-owner/v1/stations', $this->stationPayload());
        $response->assertCreated()->assertJsonPath('data.review_status', 'not_submitted')->assertJsonCount(0, 'data.documents');
        $stationId = (int) $response->json('data.station_id');

        $this->getJson("/api/customer/v1/stations/$stationId")->assertNotFound();
        $this->withBearer($token)->postJson("/api/station-owner/v1/stations/$stationId/submit-for-review")
            ->assertUnprocessable();

        $this->withBearer($token)->post("/api/station-owner/v1/stations/$stationId/documents", [
            'station_documents' => ['activity_license' => UploadedFile::fake()->create('license.pdf', 100, 'application/pdf')],
        ])->assertOk()->assertJsonPath('data.review_status', 'not_submitted');
        $this->assertDatabaseHas('station_documents', ['station_id' => $stationId, 'review_status' => 'pending']);
        $this->withoutMiddleware()->withViewErrors([])->get("/admin/verification/services/station/$stationId")
            ->assertOk()->assertSee('license.pdf');
        $this->withMiddleware();

        $this->withoutMiddleware()->patch("/admin/service-reviews/station/$stationId/status", ['status' => 'approved'])
            ->assertStatus(409);
        $this->withMiddleware();
        $this->assertDatabaseHas('stations', ['station_id' => $stationId, 'review_status' => 'not_submitted']);

        $this->withBearer($token)->postJson("/api/station-owner/v1/stations/$stationId/submit-for-review")
            ->assertOk()->assertJsonPath('data.review_status', 'pending');
        $this->getJson("/api/customer/v1/stations/$stationId")->assertNotFound();
        $this->withoutMiddleware()->patch("/admin/service-reviews/station/$stationId/status", [
            'status' => 'rejected', 'rejection_reason' => 'يرجى تحديث الترخيص.',
        ])->assertRedirect();
        $this->withMiddleware();
        $this->assertDatabaseHas('stations', ['station_id' => $stationId, 'review_status' => 'rejected']);
        $this->assertDatabaseHas('station_documents', ['station_id' => $stationId, 'review_status' => 'rejected']);
        $rejectionNotifications = $this->withBearer($token)->getJson('/api/station-owner/v1/notifications')
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('data.0.notification_title', 'تم رفض محطة «Aden EV Station»')
            ->assertJsonPath('data.0.content', 'تم رفض محطة «Aden EV Station». سبب الرفض: يرجى تحديث الترخيص.')
            ->assertJsonPath('data.0.notification_type', 'station_review')
            ->assertJsonPath('data.0.is_read', false);
        $rejectionNotificationId = (int) $rejectionNotifications->json('data.0.notification_id');
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $owner->id,
            'notification_id' => $rejectionNotificationId,
            'is_read' => false,
            'read_at' => null,
        ]);
        $this->withBearer($token)->patchJson("/api/station-owner/v1/notifications/$rejectionNotificationId/read")
            ->assertOk()->assertJsonPath('unread_count', 0);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $owner->id,
            'notification_id' => $rejectionNotificationId,
            'is_read' => true,
        ]);
        $this->assertNotNull(DB::table('user_notifications')
            ->where('user_id', $owner->id)
            ->where('notification_id', $rejectionNotificationId)
            ->value('read_at'));

        $this->withBearer($token)->post("/api/station-owner/v1/stations/$stationId/documents", [
            'station_documents' => ['activity_license' => UploadedFile::fake()->create('renewed-license.pdf', 100, 'application/pdf')],
        ])->assertOk()->assertJsonPath('data.review_status', 'rejected');
        $this->withBearer($token)->postJson("/api/station-owner/v1/stations/$stationId/submit-for-review")
            ->assertOk()->assertJsonPath('data.review_status', 'pending');

        $this->withoutMiddleware()->patch("/admin/service-reviews/station/$stationId/status", ['status' => 'approved'])
            ->assertRedirect();
        $this->withMiddleware();
        $this->assertDatabaseHas('stations', ['station_id' => $stationId, 'review_status' => 'approved']);
        $this->assertDatabaseMissing('station_documents', ['station_id' => $stationId, 'review_status' => 'pending']);
        $approvalNotifications = $this->withBearer($token)->getJson('/api/station-owner/v1/notifications')
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('data.0.notification_title', 'تم اعتماد محطة «Aden EV Station»')
            ->assertJsonPath('data.0.is_read', false);
        $approvalNotificationId = (int) $approvalNotifications->json('data.0.notification_id');
        $this->withBearer($token)->patchJson('/api/station-owner/v1/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('updated_count', 1)
            ->assertJsonPath('unread_count', 0);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $owner->id,
            'notification_id' => $approvalNotificationId,
            'is_read' => true,
        ]);
        $this->getJson("/api/customer/v1/stations/$stationId")->assertOk();
    }

    public function test_station_owner_verification_notifications_include_the_station_name(): void
    {
        [$owner, $token] = $this->makeOwner('pending');
        $this->makeStation((int) $owner->id, 'pending');

        $this->withoutMiddleware()->patch("/admin/verification/{$owner->id}/status", [
            'request_status' => 'approved',
        ])->assertRedirect();
        $this->withMiddleware();

        $notification = $this->withBearer($token)->getJson('/api/station-owner/v1/notifications')
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('data.0.notification_type', 'station_owner_review')
            ->assertJsonPath('data.0.notification_title', 'تم اعتماد طلب محطة «Aden EV Station»')
            ->assertJsonPath('data.0.content', 'تم اعتماد طلب صاحب المحطة للمحطة «Aden EV Station». يمكنك متابعة إدارة محطتك.')
            ->assertJsonPath('data.0.is_read', false);

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $owner->id,
            'notification_id' => $notification->json('data.0.notification_id'),
            'is_read' => false,
            'read_at' => null,
        ]);
    }

    public function test_booking_endpoints_are_removed(): void
    {
        $this->getJson('/api/customer/v1/bookings')->assertNotFound();
        $this->getJson('/api/customer/v1/station-bookings')->assertNotFound();
        $this->postJson('/api/customer/v1/station-bookings', [])->assertNotFound();
        $this->getJson('/api/station-owner/v1/bookings')->assertNotFound();
        $this->patchJson('/api/station-owner/v1/bookings/1/status', [])->assertNotFound();
    }
    public function test_owner_can_reply_to_reviews_update_preferences_and_read_notifications(): void
    {
        [$owner, $token] = $this->makeOwner('approved');
        $station = $this->makeStation((int) $owner->id, 'approved');
        $customerUser = $this->makeUser('customer');
        Customer::query()->create(['user_id' => $customerUser->id]);
        $rating = Rating::query()->create(['rating_type' => 'station', 'number_of_stars' => 5, 'rating_date' => now()->toDateString(), 'comment' => 'Great', 'customer_id' => $customerUser->id, 'station_id' => $station->station_id]);
        $this->assertDatabaseHas('stations', ['station_id' => $station->station_id, 'owner_id' => $owner->id]);
        $this->assertDatabaseHas('ratings', ['rating_id' => $rating->rating_id, 'station_id' => $station->station_id]);
        $ownerProfile = StationOwner::query()->findOrFail($owner->id);
        $this->assertSame(1, Rating::query()->whereIn('station_id', $ownerProfile->stations()->select('station_id'))->count());

        $this->withBearer($token)->getJson('/api/station-owner/v1/reviews')->assertOk()->assertJsonFragment(['rating_id' => $rating->rating_id]);
        $this->withBearer($token)->getJson('/api/station-owner/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_ratings_count', 1)
            ->assertJsonPath('data.average_rating', 5)
            ->assertJsonPath('data.highest_rated_station.station_id', $station->station_id)
            ->assertJsonPath('data.highest_rated_station.station_name', 'Aden EV Station');
        $this->withBearer($token)->postJson("/api/station-owner/v1/reviews/{$rating->rating_id}/reply", ['owner_reply' => 'Thank you'])->assertOk();
        $this->assertDatabaseHas('ratings', ['rating_id' => $rating->rating_id, 'owner_reply' => 'Thank you']);
        $customerToken = $customerUser->createToken('test-customer')->plainTextToken;
        $this->withBearer($customerToken)
            ->getJson("/api/customer/v1/ratings?target_type=station&target_id={$station->station_id}")
            ->assertOk()
            ->assertJsonPath('data.data.0.owner_reply', 'Thank you');
        $this->withBearer($token)->putJson('/api/station-owner/v1/notification-preferences', ['reviews' => false, 'station' => true, 'account' => false])->assertOk();
        $this->assertDatabaseHas('station_owners', ['user_id' => $owner->id]);

        $notificationId = DB::table('notifications')->insertGetId(['content' => 'Test notice', 'notification_title' => 'Notice', 'notification_type' => 'station', 'notification_time' => now()]);
        DB::table('user_notifications')->insert(['user_id' => $owner->id, 'notification_id' => $notificationId, 'is_read' => false, 'read_at' => null]);
        $this->withBearer($token)->patchJson("/api/station-owner/v1/notifications/$notificationId/read")->assertOk();
        $this->assertDatabaseHas('user_notifications', ['user_id' => $owner->id, 'notification_id' => $notificationId, 'is_read' => 1]);
        $this->withBearer($token)->patchJson('/api/station-owner/v1/notifications/read-all')->assertOk();
    }

    private function makeOwner(string $status): array
    {
        $user = $this->makeUser('station_owner');
        VerifiedUser::query()->create(['user_id' => $user->id, 'request_status' => $status]);
        StationOwner::query()->create(['user_id' => $user->id, 'facility_name' => 'Facility', 'city' => 'Aden', 'address' => 'Address', 'latitude' => 12.8, 'longitude' => 45]);
        return [$user, $user->createToken('test-owner')->plainTextToken];
    }

    private function withBearer(string $token): static
    {
        $this->app['auth']->forgetGuards();
        return $this->withToken($token);
    }

    private function makeUser(string $role): User
    {
        $user = User::query()->create(['name' => ucfirst($role), 'email' => uniqid($role . '-') . '@example.test', 'phone' => (string) random_int(770000000, 779999999), 'password' => Hash::make('password123')]);
        $attributes = ['user_type' => $role];
        if (Schema::hasColumn('users', 'status')) {
            $attributes['status'] = 'active';
        }
        $user->forceFill($attributes)->save();
        return $user;
    }

    private function makeStation(int $ownerId, string $reviewStatus): Station
    {
        $id = DB::table('stations')->insertGetId($this->stationPayload() + [
            'charger_count' => 0, 'station_image' => 'stations/demo.jpg', 'owner_id' => $ownerId,
            'admin_id' => null, 'review_status' => $reviewStatus,
        ], 'station_id');
        return Station::query()->findOrFail($id);
    }

    private function fakeImage(string $name): UploadedFile
    {
        $source = base_path('../UI/assets/station_yemen.jpg');
        return UploadedFile::fake()->createWithContent($name, file_get_contents($source));
    }

    private function stationPayload(): array
    {
        return ['station_name' => 'Aden EV Station', 'city' => 'Aden', 'address' => 'Crater', 'contact_number' => '771234500', 'latitude' => 12.8, 'longitude' => 45.0, 'opening_time' => '08:00', 'closing_time' => '22:00', 'station_status' => 'open'];
    }

    private function schema(): void
    {
        Schema::create('users', function (Blueprint $table) { $table->id(); $table->string('name'); $table->string('email')->unique(); $table->string('phone')->nullable(); $table->string('password'); $table->string('user_type')->nullable(); $table->string('status')->default('active'); $table->timestamp('email_verified_at')->nullable(); $table->rememberToken(); $table->timestamps(); });
        Schema::create('service_providers', function (Blueprint $table) { $table->unsignedBigInteger('user_id')->primary(); $table->string('service_provider_status')->default('pending'); $table->string('service_type')->default('workshop'); $table->boolean('is_available')->default(true); });
        Schema::create('personal_access_tokens', function (Blueprint $table) { $table->id(); $table->morphs('tokenable'); $table->string('name'); $table->string('token', 64)->unique(); $table->text('abilities')->nullable(); $table->timestamp('last_used_at')->nullable(); $table->timestamp('expires_at')->nullable(); $table->timestamps(); });
        Schema::create('verified_users', function (Blueprint $table) { $table->unsignedBigInteger('user_id')->primary(); $table->string('request_status')->default('pending'); $table->text('rejection_reason')->nullable(); $table->timestamp('reviewed_at')->nullable(); });
        Schema::create('station_owners', function (Blueprint $table) { $table->unsignedBigInteger('user_id')->primary(); $table->string('facility_name')->nullable(); $table->string('facility_type')->nullable(); $table->string('city')->nullable(); $table->string('address')->nullable(); $table->string('commercial_register')->nullable(); $table->decimal('latitude', 10, 7)->nullable(); $table->decimal('longitude', 10, 7)->nullable(); $table->string('facility_image')->nullable(); $table->json('notification_preferences')->nullable(); });
        Schema::create('documents', function (Blueprint $table) { $table->id('document_id'); $table->string('document_type'); $table->text('document_link'); $table->date('submission_date'); $table->unsignedBigInteger('user_id'); });
        Schema::create('stations', function (Blueprint $table) { $table->id('station_id'); $table->string('station_name'); $table->string('city', 120)->nullable(); $table->string('address'); $table->unsignedInteger('charger_count'); $table->string('station_image'); $table->decimal('latitude', 10, 7); $table->decimal('longitude', 10, 7); $table->string('contact_number'); $table->time('opening_time'); $table->time('closing_time'); $table->string('station_status'); $table->unsignedBigInteger('owner_id'); $table->unsignedBigInteger('admin_id')->nullable(); $table->string('review_status')->default('not_submitted'); $table->text('rejection_reason')->nullable(); $table->timestamp('reviewed_at')->nullable(); });
        Schema::create('station_documents', function (Blueprint $table) { $table->id('station_document_id'); $table->unsignedBigInteger('station_id'); $table->string('document_type'); $table->string('document_name')->nullable(); $table->string('document_link', 2048); $table->string('review_status')->default('pending'); $table->date('submission_date'); $table->timestamps(); });
        Schema::create('chargers', function (Blueprint $table) { $table->unsignedBigInteger('station_id'); $table->unsignedBigInteger('charger_id'); $table->decimal('charger_capacity', 8, 2); $table->string('charger_type'); $table->string('charger_status'); $table->string('charger_code')->nullable(); $table->decimal('price_per_kwh', 10, 2)->default(0); $table->char('tariff_currency', 3)->default('YER'); $table->primary(['station_id', 'charger_id']); });
        Schema::create('customers', function (Blueprint $table) { $table->unsignedBigInteger('user_id')->primary(); $table->string('current_location')->nullable(); });
        Schema::create('ratings', function (Blueprint $table) { $table->id('rating_id'); $table->string('rating_type'); $table->unsignedTinyInteger('number_of_stars'); $table->date('rating_date'); $table->text('comment')->nullable(); $table->unsignedBigInteger('customer_id'); $table->unsignedBigInteger('car_id')->nullable(); $table->unsignedBigInteger('service_provider_id')->nullable(); $table->unsignedBigInteger('station_id')->nullable(); $table->text('owner_reply')->nullable(); $table->timestamp('replied_at')->nullable(); });
        Schema::create('notifications', function (Blueprint $table) { $table->id('notification_id'); $table->text('content'); $table->string('notification_title'); $table->string('notification_type'); $table->dateTime('notification_time'); });
        Schema::create('user_notifications', function (Blueprint $table) { $table->unsignedBigInteger('user_id'); $table->unsignedBigInteger('notification_id'); $table->boolean('is_read')->default(false); $table->timestamp('read_at')->nullable(); $table->primary(['user_id', 'notification_id']); });
        Schema::create('station_owner_branches', function (Blueprint $table) { $table->id(); $table->unsignedBigInteger('owner_id'); $table->string('branch_name'); $table->string('address'); $table->string('contact_number')->nullable(); $table->decimal('latitude', 10, 7)->nullable(); $table->decimal('longitude', 10, 7)->nullable(); $table->timestamps(); });
    }
}
