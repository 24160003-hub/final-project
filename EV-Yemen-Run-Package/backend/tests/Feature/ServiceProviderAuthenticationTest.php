<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceProviderAuthenticationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => false,
            ],
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        $storageRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR
            .'ev-yemen-provider-auth-'.getmypid().'-'.spl_object_id($this);
        if (! is_dir($storageRoot)) {
            mkdir($storageRoot, 0777, true);
        }
        config(['filesystems.disks.local.root' => $storageRoot]);
        Storage::forgetDisk('local');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('email_verified_at')->nullable();
            $table->string('password');
            $table->string('phone')->nullable();
            $table->string('user_type')->nullable();
            $table->string('status')->nullable()->default('active');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('verified_users', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary();
            $table->string('request_status')->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
        });

        Schema::create('service_providers', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary();
            $table->string('service_provider_status');
            $table->string('service_type');
            $table->boolean('is_available')->default(true);
            $table->json('notification_preferences')->nullable();
            $table->boolean('settings_initialized')->default(false);
        });

        Schema::create('documents', function (Blueprint $table): void {
            $table->id('document_id');
            $table->unsignedBigInteger('user_id');
            $table->string('document_type');
            $table->text('document_link');
            $table->string('original_name')->nullable();
            $table->date('submission_date');
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->id('notification_id');
            $table->text('content');
            $table->string('notification_title');
            $table->string('notification_type');
            $table->dateTime('notification_time');
        });
        Schema::create('user_notifications', function (Blueprint $table): void {
            $table->unsignedBigInteger('notification_id');
            $table->unsignedBigInteger('user_id');
            $table->primary(['user_id', 'notification_id']);
        });
        Schema::create('admins', function (Blueprint $table): void {
            $table->unsignedBigInteger('admin_id')->primary();
            $table->string('permission_level')->nullable();
        });

        Schema::create('facilities', function (Blueprint $table): void {
            $table->id('facility_id');
            $table->unsignedBigInteger('user_id');
            $table->string('facility_name');
            $table->string('facility_city')->nullable();
            $table->string('facility_address');
            $table->string('facility_location');
            $table->boolean('is_available')->default(true);
            $table->string('business_category')->nullable();
            $table->string('commercial_registration_number')->nullable()->unique();
            $table->string('review_status')->default('approved');
        });

        Schema::create('customers', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary();
        });
        Schema::create('ratings', function (Blueprint $table): void {
            $table->id('rating_id');
            $table->string('rating_type');
            $table->unsignedTinyInteger('number_of_stars');
            $table->date('rating_date');
            $table->text('comment')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('reviewer_user_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable();
            $table->unsignedBigInteger('service_provider_id')->nullable();
            $table->unsignedBigInteger('station_id')->nullable();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function test_approved_provider_can_login_check_session_and_logout(): void
    {
        $user = $this->makeProvider();

        $login = $this->postJson('/api/auth/login', [
            'identifier' => $user->email,
            'password' => 'Provider@123',
        ]);

        $login->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.role', 'service_provider')
            ->assertJsonMissingPath('data.user.password');

        $plainToken = $login->json('data.token');
        $this->assertNotEmpty($plainToken);

        $this->withToken($plainToken)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', $user->email);

        $tokenId = $user->tokens()->firstOrFail()->getKey();
        $this->withToken($plainToken)
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenId]);
    }

    public function test_provider_can_login_using_yemen_phone_number(): void
    {
        $this->makeProvider(phone: '770000003');

        $this->postJson('/api/auth/login', [
            'identifier' => '+967 770000003',
            'password' => 'Provider@123',
        ])->assertOk()->assertJsonPath('data.user.role', 'service_provider');
    }

    public function test_invalid_credentials_and_non_provider_roles_are_rejected(): void
    {
        $provider = $this->makeProvider();

        $this->postJson('/api/auth/login', [])->assertUnprocessable();

        $this->postJson('/api/auth/login', [
            'identifier' => $provider->email,
            'password' => 'incorrect',
        ])->assertUnauthorized()->assertJsonPath('code', 'invalid_credentials');

        $customer = User::query()->forceCreate([
            'name' => 'Customer',
            'email' => 'customer@example.test',
            'phone' => '770000004',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('Provider@123'),
        ]);

        $this->postJson('/api/auth/login', [
            'identifier' => $customer->email,
            'password' => 'Provider@123',
        ])->assertForbidden()->assertJsonPath('code', 'wrong_role');
    }

    public function test_inactive_or_unapproved_providers_cannot_login(): void
    {
        $inactive = $this->makeProvider(phone: '770000005', status: 'suspended');
        $this->postJson('/api/auth/login', [
            'identifier' => $inactive->email,
            'password' => 'Provider@123',
        ])->assertForbidden()->assertJsonPath('code', 'account_inactive');

        $pending = $this->makeProvider(
            phone: '770000006',
            verificationStatus: 'pending'
        );
        $this->postJson('/api/auth/login', [
            'identifier' => $pending->email,
            'password' => 'Provider@123',
        ])->assertForbidden()->assertJsonPath('code', 'provider_not_approved');
    }

    public function test_provider_can_read_and_update_only_editable_profile_fields(): void
    {
        $user = $this->makeProvider();
        $login = $this->postJson('/api/auth/login', [
            'identifier' => $user->email,
            'password' => 'Provider@123',
        ])->assertOk();
        $token = $login->json('data.token');

        $this->withToken($token)->getJson('/api/auth/service-provider/profile')
            ->assertOk()
            ->assertJsonPath('data.profile.user.id', $user->id)
            ->assertJsonPath('data.profile.service_type', 'facility')
            ->assertJsonPath('data.profile.verification_status', 'approved')
            ->assertJsonPath('data.profile.facility.name', 'Existing Workshop');

        $this->withToken($token)->patchJson('/api/auth/service-provider/profile', [
            'name' => 'Updated Provider',
            'email' => 'updated-provider@example.test',
            'phone' => '770000009',
            'business_name' => 'Updated Workshop',
            'city' => 'Aden',
            'address' => 'Crater',
            'latitude' => 12.7794,
            'longitude' => 45.0367,
            'commercial_registration_number' => 'CR-UPDATED-001',
            'category' => 'Maintenance',
            'user_type' => 'admin',
            'service_provider_status' => 'active',
            'verification_status' => 'approved',
        ])->assertOk()
            ->assertJsonPath('data.profile.user.name', 'Updated Provider')
            ->assertJsonPath('data.profile.facility.name', 'Updated Workshop')
            ->assertJsonPath('data.profile.facility.city', 'Aden')
            ->assertJsonPath('data.profile.facility.location', '12.7794,45.0367');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Provider',
            'user_type' => 'service_provider',
        ]);
        $this->assertDatabaseHas('service_providers', [
            'user_id' => $user->id,
            'service_provider_status' => 'active',
        ]);
        $this->assertDatabaseHas('verified_users', [
            'user_id' => $user->id,
            'request_status' => 'approved',
        ]);
        $this->assertDatabaseHas('facilities', [
            'user_id' => $user->id,
            'facility_location' => '12.7794,45.0367',
        ]);
    }

    public function test_profile_api_requires_provider_token_and_validates_edits(): void
    {
        $user = $this->makeProvider();
        $this->getJson('/api/auth/service-provider/profile')->assertUnauthorized();

        $token = $this->postJson('/api/auth/login', [
            'identifier' => $user->email,
            'password' => 'Provider@123',
        ])->json('data.token');

        $this->withToken($token)->patchJson('/api/auth/service-provider/profile', [
            'email' => 'bad-email',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    public function test_provider_can_rate_platform_and_only_sees_ratings_for_their_own_service(): void
    {
        $provider = $this->makeProvider();
        $other = $this->makeProvider('770000010');
        $customer = User::query()->forceCreate([
            'name' => 'Rating Customer', 'email' => 'rating-customer@example.test',
            'phone' => '770000099', 'user_type' => 'customer', 'status' => 'active',
            'password' => Hash::make('Customer@123'),
        ]);
        DB::table('customers')->insert(['user_id' => $customer->id]);
        foreach ([
            ['rating_type' => 'service_provider', 'number_of_stars' => 4, 'rating_date' => now()->toDateString(), 'comment' => 'خدمة جيدة', 'customer_id' => $customer->id, 'service_provider_id' => $provider->id],
            ['rating_type' => 'service_provider', 'number_of_stars' => 2, 'rating_date' => now()->toDateString(), 'comment' => 'تقييم آخر', 'customer_id' => $customer->id, 'service_provider_id' => $other->id],
            ['rating_type' => 'platform', 'number_of_stars' => 5, 'rating_date' => now()->toDateString(), 'comment' => 'تقييم المنصة', 'customer_id' => $customer->id],
        ] as $row) DB::table('ratings')->insert($row);
        $token = $provider->createToken('ratings-test', ['service-provider'])->plainTextToken;
        $this->withToken($token)->getJson('/api/auth/service-provider/ratings')
            ->assertOk()->assertJsonPath('data.count', 1)
            ->assertJsonPath('data.ratings.0.comment', 'خدمة جيدة');
        $this->withToken($token)->postJson('/api/auth/service-provider/ratings/platform', [
            'number_of_stars' => 5, 'comment' => 'تطبيق مفيد', 'user_id' => $other->id,
            'service_provider_id' => $other->id,
        ])->assertCreated();
        $this->assertDatabaseHas('ratings', [
            'rating_type' => 'platform', 'reviewer_user_id' => $provider->id,
            'customer_id' => null, 'service_provider_id' => null, 'comment' => 'تطبيق مفيد',
        ]);
    }

    public function test_provider_settings_are_saved_in_database_and_preferences_merge(): void
    {
        $provider = $this->makeProvider();
        $token = $provider->createToken('settings-test', ['service-provider'])->plainTextToken;

        $this->withToken($token)->getJson('/api/auth/service-provider/settings')
            ->assertOk()
            ->assertJsonPath('data.is_available', true)
            ->assertJsonPath('data.settings_initialized', false);

        $this->withToken($token)->patchJson('/api/auth/service-provider/settings', [
            'is_available' => false,
            'notification_preferences' => ['reviews' => false, 'offers' => true],
        ])->assertOk()
            ->assertJsonPath('data.is_available', false)
            ->assertJsonPath('data.notification_preferences.reviews', false)
            ->assertJsonPath('data.notification_preferences.account', true)
            ->assertJsonPath('data.notification_preferences.offers', true);

        $this->assertDatabaseHas('service_providers', [
            'user_id' => $provider->id,
            'is_available' => 0,
            'settings_initialized' => 1,
        ]);
        $this->assertSame([
            'reviews' => false,
            'account' => true,
            'offers' => true,
        ], DB::table('service_providers')->where('user_id', $provider->id)
            ->value('notification_preferences')
                ? json_decode(DB::table('service_providers')->where('user_id', $provider->id)
                    ->value('notification_preferences'), true)
                : null);
    }

    public function test_provider_can_only_read_their_own_verification_document_metadata(): void
    {
        $provider = $this->makeProvider();
        $other = $this->makeProvider('770000011');
        Storage::disk('local')->put('provider-verification/'.$provider->id.'/identity.pdf', '%PDF-1.4');
        Storage::disk('local')->put('provider-verification/'.$other->id.'/identity.pdf', '%PDF-1.4');
        DB::table('documents')->insert([
            'user_id' => $provider->id,
            'document_type' => 'identity',
            'document_link' => 'provider-verification/'.$provider->id.'/identity.pdf',
            'original_name' => 'identity.pdf',
            'submission_date' => now()->toDateString(),
        ]);
        $otherDocumentId = DB::table('documents')->insertGetId([
            'user_id' => $other->id,
            'document_type' => 'identity',
            'document_link' => 'provider-verification/'.$other->id.'/identity.pdf',
            'original_name' => 'other-identity.pdf',
            'submission_date' => now()->toDateString(),
        ], 'document_id');
        $token = $provider->createToken('documents-test', ['service-provider'])->plainTextToken;

        $this->withToken($token)->getJson('/api/auth/service-provider/verification-documents')
            ->assertOk()
            ->assertJsonPath('data.request_status', 'approved')
            ->assertJsonPath('data.documents.0.name', 'identity.pdf')
            ->assertJsonPath('data.documents.0.available', true);
        $this->withToken($token)->get('/api/auth/service-provider/verification-documents/'.$otherDocumentId.'/file')
            ->assertNotFound();
    }

    public function test_notification_preferences_filter_known_categories_only(): void
    {
        $provider = $this->makeProvider();
        DB::table('service_providers')->where('user_id', $provider->id)->update([
            'notification_preferences' => json_encode([
                'reviews' => false,
                'account' => true,
                'offers' => true,
            ]),
            'settings_initialized' => 1,
        ]);
        foreach ([
            ['notification_title' => 'Review', 'notification_type' => 'rating'],
            ['notification_title' => 'Offer', 'notification_type' => 'offer'],
            ['notification_title' => 'Account', 'notification_type' => 'verification'],
            ['notification_title' => 'Other', 'notification_type' => 'custom'],
        ] as $index => $item) {
            $notificationId = DB::table('notifications')->insertGetId([
                ...$item,
                'content' => $item['notification_title'],
                'notification_time' => now()->addSeconds($index)->toDateTimeString(),
            ], 'notification_id');
            DB::table('user_notifications')->insert([
                'notification_id' => $notificationId,
                'user_id' => $provider->id,
            ]);
        }
        $token = $provider->createToken('notifications-test', ['service-provider'])->plainTextToken;

        $this->withToken($token)->getJson('/api/auth/service-provider/notifications')
            ->assertOk()
            ->assertJsonCount(3, 'data.notifications')
            ->assertJsonMissing(['type' => 'rating'])
            ->assertJsonFragment(['type' => 'verification'])
            ->assertJsonFragment(['type' => 'offer'])
            ->assertJsonFragment(['type' => 'custom']);
    }

    public function test_replacing_verification_document_preserves_old_file_and_returns_account_to_review(): void
    {
        $provider = $this->makeProvider(verificationStatus: 'rejected');
        $admin = User::query()->forceCreate([
            'name' => 'Admin', 'email' => 'admin-docs@example.test',
            'user_type' => 'admin', 'status' => 'active', 'password' => Hash::make('Admin@123'),
        ]);
        DB::table('admins')->insert(['admin_id' => $admin->id, 'permission_level' => 'full']);
        $oldPath = 'provider-verification/'.$provider->id.'/identity-old.pdf';
        Storage::disk('local')->put($oldPath, '%PDF-1.4 old document');
        DB::table('documents')->insert([
            'user_id' => $provider->id,
            'document_type' => 'identity',
            'document_link' => $oldPath,
            'original_name' => 'identity-old.pdf',
            'submission_date' => now()->subDay()->toDateString(),
        ]);
        $token = $provider->createToken('document-replace-test', ['service-provider'])->plainTextToken;

        $this->withToken($token)->getJson('/api/auth/service-provider/verification-documents')
            ->assertOk()
            ->assertJsonFragment(['name' => 'identity-old.pdf']);

        $response = $this->withToken($token)->post(
            '/api/auth/service-provider/verification-documents',
            ['documents' => ['identity' => UploadedFile::fake()->createWithContent('identity-new.pdf', "%PDF-1.4\nnew verification document")]],
            ['Accept' => 'application/json']
        );

        $response->assertCreated()
            ->assertJsonPath('data.request_status', 'pending')
            ->assertJsonPath('data.service_provider_status', 'pending');
        $this->assertDatabaseHas('verified_users', [
            'user_id' => $provider->id,
            'request_status' => 'pending',
        ]);
        $this->assertDatabaseHas('service_providers', [
            'user_id' => $provider->id,
            'service_provider_status' => 'pending',
        ]);
        $this->assertDatabaseCount('documents', 2);
        $this->assertDatabaseHas('documents', [
            'user_id' => $provider->id,
            'document_type' => 'identity',
            'original_name' => 'identity-new.pdf',
        ]);
        $this->assertTrue(Storage::disk('local')->exists($oldPath));
        $this->assertDatabaseHas('notifications', [
            'notification_type' => 'provider_documents_resubmission',
        ]);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $admin->id]);
        $this->withToken($token)->getJson('/api/auth/service-provider/ratings')->assertForbidden();
    }

    private function makeProvider(
        string $phone = '770000003',
        string $status = 'active',
        string $verificationStatus = 'approved'
    ): User {
        $user = User::query()->forceCreate([
            'name' => 'Service Provider',
            'email' => "provider-{$phone}@example.test",
            'phone' => $phone,
            'user_type' => 'service_provider',
            'status' => $status,
            'password' => Hash::make('Provider@123'),
            'email_verified_at' => now(),
        ]);

        DB::table('verified_users')->insert([
            'user_id' => $user->id,
            'request_status' => $verificationStatus,
        ]);
        DB::table('service_providers')->insert([
            'user_id' => $user->id,
            'service_provider_status' => 'active',
            'service_type' => 'facility',
        ]);
        DB::table('facilities')->insert([
            'user_id' => $user->id,
            'facility_name' => 'Existing Workshop',
            'facility_city' => 'Sana’a',
            'facility_address' => 'Old Town',
            'facility_location' => '15.2,44.1',
            'business_category' => 'Repairs',
            'commercial_registration_number' => "CR-{$phone}",
            'review_status' => 'approved',
        ]);

        return $user;
    }
}
