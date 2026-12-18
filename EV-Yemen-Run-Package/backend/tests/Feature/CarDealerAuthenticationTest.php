<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Mail\Mailable;
use Tests\TestCase;

class CarDealerAuthenticationTest extends TestCase
{
    private string $testStorageRoot;
    private string $testViewRoot;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'logging.default' => 'null',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => false,
            ],
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('phone')->nullable();
            $table->string('user_type')->nullable();
            $table->string('status')->default('active');
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('verified_users', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary();
            $table->string('request_status')->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
        });
        Schema::create('car_dealers', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary();
        });
        Schema::create('service_providers', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary();
            $table->string('service_provider_status');
            $table->string('service_type');
            $table->string('provider_subtype')->nullable();
        });
        Schema::create('station_owners', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary();
        });
        Schema::create('showrooms', function (Blueprint $table): void {
            $table->id('showroom_id');
            $table->string('showroom_name');
            $table->string('showroom_location');
            $table->string('commercial_registration_number');
            $table->string('showroom_address');
            $table->unsignedBigInteger('user_id');
            $table->string('image_path')->nullable();
        });
        Schema::create('stations', function (Blueprint $table): void {
            $table->id('station_id');
            $table->unsignedBigInteger('owner_id')->nullable();
        });
        Schema::create('facilities', function (Blueprint $table): void {
            $table->id('facility_id');
            $table->unsignedBigInteger('user_id')->nullable();
        });
        Schema::create('models', function (Blueprint $table): void {
            $table->id('model_id');
            $table->string('model_name')->nullable();
        });
        Schema::create('cars', function (Blueprint $table): void {
            $table->id('car_id');
            $table->unsignedBigInteger('dealer_id')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
        });
        Schema::create('documents', function (Blueprint $table): void {
            $table->id('document_id');
            $table->string('document_type');
            $table->text('document_link');
            $table->string('original_name')->nullable();
            $table->date('submission_date');
            $table->unsignedBigInteger('user_id');
        });
        Schema::create('admins', function (Blueprint $table): void {
            $table->unsignedBigInteger('admin_id')->primary();
            $table->string('permission_level');
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->id('notification_id');
            $table->string('notification_title');
            $table->text('content');
            $table->string('notification_type');
            $table->timestamp('notification_time');
        });
        Schema::create('user_notifications', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('notification_id');
            $table->primary(['user_id', 'notification_id']);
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
        $this->testStorageRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR
            .'ev-yemen-dealer-auth-'.getmypid().'-'.spl_object_id($this);
        File::ensureDirectoryExists($this->testStorageRoot);
        config(['filesystems.disks.local.root' => $this->testStorageRoot]);
        Storage::forgetDisk('local');
        $this->testViewRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR
            .'ev-yemen-dealer-views-'.getmypid().'-'.spl_object_id($this);
        File::ensureDirectoryExists($this->testViewRoot);
        config(['view.compiled' => $this->testViewRoot]);
        app()->forgetInstance('blade.compiler');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->testStorageRoot);
        File::deleteDirectory($this->testViewRoot);
        Storage::forgetDisk('local');
        parent::tearDown();
    }

    public function test_registration_saves_dealer_and_all_uploaded_files_as_pending(): void
    {
        Mail::fake();
        $response = $this->post('/api/car-dealers', $this->registrationData(), [
            'Accept' => 'application/json',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.role', 'car_dealer')
            ->assertJsonPath('data.verification_status', 'pending')
            ->assertJsonPath('data.email_verified', false)
            ->assertJsonPath('data.verification_email_sent', true);

        $userId = $response->json('data.user.id');
        $this->assertDatabaseHas('users', [
            'id' => $userId,
            'user_type' => 'car_dealer',
            'phone' => '+967777123456',
        ]);
        $this->assertDatabaseHas('verified_users', [
            'user_id' => $userId,
            'request_status' => 'pending',
        ]);
        $this->assertDatabaseHas('users', ['id' => $userId, 'email_verified_at' => null]);
        Mail::assertSent(Mailable::class, fn (Mailable $mail): bool =>
            $mail->hasTo('dealer-registration@example.com')
                && str_contains($mail->subject, 'تأكيد البريد الإلكتروني')
        );
        $this->assertDatabaseHas('car_dealers', ['user_id' => $userId]);
        $this->assertDatabaseHas('showrooms', [
            'user_id' => $userId,
            'showroom_name' => 'معرض الاختبار',
            'commercial_registration_number' => 'DEALER-TEST-001',
        ]);
        $showroomImagePath = DB::table('showrooms')
            ->where('user_id', $userId)
            ->value('image_path');
        $this->assertNotEmpty($showroomImagePath);
        Storage::disk('local')->assertExists($showroomImagePath);
        $this->assertDatabaseCount('documents', 5);
        $this->assertDatabaseHas('documents', [
            'user_id' => $userId,
            'document_type' => 'showroom_image',
        ]);
        foreach (DB::table('documents')->where('user_id', $userId)->pluck('document_link') as $path) {
            Storage::disk('local')->assertExists($path);
        }
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_registration_verification_link_confirms_email_once_without_approving_request(): void
    {
        Mail::fake();
        $response = $this->post('/api/car-dealers', $this->registrationData(), [
            'Accept' => 'application/json',
        ])->assertCreated();
        $userId = $response->json('data.user.id');
        $url = $this->verificationUrlFor('dealer-registration@example.com');

        $this->assertStringStartsWith(rtrim(config('app.url'), '/').'/car-dealer/email/verify/', $url);
        $this->get($url)->assertOk()
            ->assertSee('تم تأكيد البريد الإلكتروني')
            ->assertSee('يبقى طلب وكيل السيارات قيد مراجعة الإدارة');

        $this->assertNotNull(DB::table('users')->where('id', $userId)->value('email_verified_at'));
        $this->assertDatabaseHas('verified_users', [
            'user_id' => $userId,
            'request_status' => 'pending',
        ]);
        $this->get($url)->assertGone();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_verification_link_rejects_tampering_expiry_and_changed_email(): void
    {
        Mail::fake();
        $this->post('/api/car-dealers', $this->registrationData(), [
            'Accept' => 'application/json',
        ])->assertCreated();
        $url = $this->verificationUrlFor('dealer-registration@example.com');

        $tampered = preg_replace('~signature=[^&]+~', 'signature=invalid', $url);
        $this->get($tampered)->assertForbidden();

        $this->travel(61)->minutes();
        $this->get($url)->assertForbidden();
    }

    public function test_verification_link_rejects_when_account_email_has_changed(): void
    {
        Mail::fake();
        $response = $this->post('/api/car-dealers', $this->registrationData(), [
            'Accept' => 'application/json',
        ])->assertCreated();
        $userId = $response->json('data.user.id');
        $url = $this->verificationUrlFor('dealer-registration@example.com');

        DB::table('users')->where('id', $userId)->update(['email' => 'changed@example.com']);
        $this->get($url)->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $userId, 'email_verified_at' => null]);
        $this->assertDatabaseHas('verified_users', ['user_id' => $userId, 'request_status' => 'pending']);
    }

    public function test_public_resend_is_neutral_and_sends_only_for_unverified_dealer(): void
    {
        Mail::fake();
        $dealerId = $this->createDealer('pending', false);

        $known = $this->postJson('/api/car-dealers/email/resend', ['email' => 'dealer@example.com'])
            ->assertAccepted();
        $unknown = $this->postJson('/api/car-dealers/email/resend', ['email' => 'missing@example.com'])
            ->assertAccepted();

        $this->assertSame($known->json('message'), $unknown->json('message'));
        Mail::assertSent(Mailable::class, fn (Mailable $mail): bool =>
            $mail->hasTo('dealer@example.com') && str_contains($mail->subject, 'تأكيد البريد الإلكتروني')
        );
        Mail::assertSentTimes(Mailable::class, 1);

        DB::table('users')->where('id', $dealerId)->update(['email_verified_at' => now()]);
        $this->postJson('/api/car-dealers/email/resend', ['email' => 'dealer@example.com'])
            ->assertAccepted();
        Mail::assertSentTimes(Mailable::class, 1);
    }

    public function test_public_resend_endpoint_is_rate_limited(): void
    {
        Mail::fake();
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->postJson('/api/car-dealers/email/resend', ['email' => 'missing@example.com'])
                ->assertAccepted();
        }
        $this->postJson('/api/car-dealers/email/resend', ['email' => 'missing@example.com'])
            ->assertTooManyRequests();
        Mail::assertNothingOutgoing();
    }

    public function test_pending_dealer_cannot_login_or_receive_a_token(): void
    {
        $userId = $this->createDealer('pending');

        $this->postJson('/api/auth/login', [
            'identifier' => 'dealer@example.com',
            'password' => 'incorrect-password',
        ])->assertUnauthorized()
            ->assertJsonPath('code', 'invalid_credentials');

        $this->postJson('/api/auth/login', [
            'identifier' => '+967777123456',
            'password' => 'Dealer@123',
        ])->assertUnprocessable()
            ->assertJsonPath('code', 'dealer_email_required');

        $this->postJson('/api/auth/login', [
            'identifier' => 'dealer@example.com',
            'password' => 'Dealer@123',
        ])->assertForbidden()
            ->assertJsonPath('code', 'dealer_pending');

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('verified_users', [
            'user_id' => $userId,
            'request_status' => 'pending',
        ]);
    }

    public function test_approved_dealer_can_login_and_access_role_checked_me_endpoint(): void
    {
        $userId = $this->createDealer('approved');

        $login = $this->postJson('/api/auth/login', [
            'identifier' => 'DEALER@example.com',
            'password' => 'Dealer@123',
        ])->assertOk()
            ->assertJsonPath('data.user.role', 'car_dealer')
            ->assertJsonPath('data.user.verification_status', 'approved');

        $token = $login->json('data.token');
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $userId]);
        $this->withToken($token)->getJson('/api/auth/car-dealer/me')
            ->assertOk()
            ->assertJsonPath('data.user.role', 'car_dealer');
        $this->withToken($token)->getJson('/api/auth/me')->assertForbidden();
    }

    public function test_rejected_dealer_login_returns_rejection_status_without_token(): void
    {
        $this->createDealer('rejected');

        $this->postJson('/api/auth/login', [
            'identifier' => 'dealer@example.com',
            'password' => 'Dealer@123',
        ])->assertForbidden()
            ->assertJsonPath('code', 'dealer_rejected')
            ->assertJsonPath('rejection_reason', 'وثيقة غير واضحة');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_unverified_dealer_cannot_login_even_when_approved_and_old_tokens_are_blocked(): void
    {
        $userId = $this->createDealer('approved', false);
        $user = \App\Models\User::findOrFail($userId);
        $oldToken = $user->createToken('old-car-dealer-token', ['car-dealer'])->plainTextToken;

        $this->postJson('/api/auth/login', [
            'identifier' => 'dealer@example.com',
            'password' => 'Dealer@123',
        ])->assertForbidden()
            ->assertJsonPath('code', 'dealer_email_not_verified');

        $this->withToken($oldToken)->getJson('/api/auth/car-dealer/me')
            ->assertForbidden()
            ->assertJsonPath('code', 'dealer_email_not_verified');
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseHas('verified_users', ['user_id' => $userId, 'request_status' => 'approved']);
    }

    public function test_invalid_registration_does_not_create_user(): void
    {
        $data = $this->registrationData();
        unset($data['documents']['identity']);
        $data['email'] = 'not-an-email';

        $this->post('/api/car-dealers', $data, [
            'Accept' => 'application/json',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'documents.identity']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_admin_decision_emails_are_sent_to_car_dealer_once_and_not_to_admin(): void
    {
        Mail::fake();
        $dealerId = $this->createDealer('pending', false);
        $dealerEmail = DB::table('users')->where('id', $dealerId)->value('email');
        $admin = $this->createAdmin();
        $decisionUrl = "/admin/verification/{$dealerId}/status";

        $this->actingAs($admin)->from("/admin/verification/{$dealerId}")
            ->patch($decisionUrl, ['request_status' => 'pending'])
            ->assertRedirect();
        Mail::assertNothingOutgoing();

        $this->actingAs($admin)->from("/admin/verification/{$dealerId}")
            ->patch($decisionUrl, ['request_status' => 'approved'])
            ->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $dealerId, 'email_verified_at' => null]);
        Mail::assertSent(Mailable::class, fn (Mailable $mail): bool =>
            $mail->hasTo($dealerEmail) && str_contains($mail->subject, 'الموافقة')
        );
        Mail::assertNotSent(Mailable::class, fn (Mailable $mail): bool =>
            $mail->hasTo($admin->email)
        );
        Mail::assertSentTimes(Mailable::class, 1);

        $this->actingAs($admin)->from("/admin/verification/{$dealerId}")
            ->patch($decisionUrl, ['request_status' => 'approved'])
            ->assertRedirect();
        Mail::assertSentTimes(Mailable::class, 1);

        $this->actingAs($admin)->from("/admin/verification/{$dealerId}")
            ->patch($decisionUrl, [
                'request_status' => 'rejected',
                'rejection_reason' => 'يرجى إرفاق نسخة أوضح من الترخيص.',
            ])
            ->assertRedirect();
        Mail::assertSent(Mailable::class, fn (Mailable $mail): bool =>
            $mail->hasTo($dealerEmail)
                && str_contains($mail->render(), 'يرجى إرفاق نسخة أوضح من الترخيص.')
        );
        Mail::assertSentTimes(Mailable::class, 2);

        $this->actingAs($admin)->from("/admin/verification/{$dealerId}")
            ->patch($decisionUrl, [
                'request_status' => 'rejected',
                'rejection_reason' => 'يرجى إرفاق نسخة أوضح من الترخيص.',
            ])
            ->assertRedirect();
        Mail::assertSentTimes(Mailable::class, 2);
    }

    public function test_admin_car_dealer_review_shows_image_preview_and_protected_original(): void
    {
        Mail::fake();
        $response = $this->post('/api/car-dealers', $this->registrationData(), [
            'Accept' => 'application/json',
        ])->assertCreated();
        $userId = $response->json('data.user.id');
        $document = DB::table('documents')
            ->where('user_id', $userId)
            ->where('document_type', 'identity')
            ->first();
        $admin = $this->createAdmin();
        $url = "/admin/verification/documents/{$document->document_id}";
        $original = Storage::disk('local')->get($document->document_link);

        $this->get($url)->assertRedirect('/admin/login');
        $this->actingAs($admin)
            ->get("/admin/verification/{$userId}")
            ->assertOk()
            ->assertSee('src="data:image/png;base64,'.base64_encode($original).'"', false)
            ->assertSee('href="'.$url.'"', false);

        $image = $this->actingAs($admin)->get($url);
        $image->assertOk()
            ->assertHeader('content-type', 'image/png')
            ->assertHeader('content-disposition', 'inline; filename=identity.png');
        $this->assertSame($original, $image->streamedContent());
    }

    public function test_admin_review_serves_jpeg_and_pdf_documents_without_changing_private_access(): void
    {
        Mail::fake();
        $data = $this->registrationData();
        $jpegBytes = file_get_contents(base_path('vendor/livewire/livewire/src/Features/SupportFileUploads/browser_test_image_big.jpg'));
        $this->assertIsString($jpegBytes);
        $data['documents']['identity'] = UploadedFile::fake()->createWithContent('identity.jpg', $jpegBytes);

        $registered = $this->post('/api/car-dealers', $data, ['Accept' => 'application/json'])
            ->assertCreated();
        $userId = $registered->json('data.user.id');
        $jpeg = DB::table('documents')->where('user_id', $userId)->where('document_type', 'identity')->first();
        $pdf = DB::table('documents')->where('user_id', $userId)->where('document_type', 'agency_license')->first();
        $admin = $this->createAdmin();

        $this->actingAs($admin)->get("/admin/verification/{$userId}")
            ->assertOk()
            ->assertSee('src="data:image/jpeg;base64,'.base64_encode($jpegBytes).'"', false)
            ->assertSee('href="/admin/verification/documents/'.$jpeg->document_id.'"', false);

        $jpegResponse = $this->actingAs($admin)->get("/admin/verification/documents/{$jpeg->document_id}");
        $jpegResponse->assertOk()
            ->assertHeader('content-type', 'image/jpeg')
            ->assertHeader('content-disposition', 'inline; filename=identity.jpg');
        $this->assertSame(hash('sha256', $jpegBytes), hash('sha256', $jpegResponse->streamedContent()));

        $pdfBytes = "%PDF-1.7\nEV Yemen dealer test document\n%%EOF";
        Storage::disk('local')->put($pdf->document_link, $pdfBytes);
        $pdfResponse = $this->actingAs($admin)->get("/admin/verification/documents/{$pdf->document_id}");
        $pdfResponse->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename=agency.pdf');
        $this->assertSame(hash('sha256', $pdfBytes), hash('sha256', $pdfResponse->streamedContent()));
    }

    private function createDealer(string $status, bool $emailVerified = true): int
    {
        $userId = DB::table('users')->insertGetId([
            'name' => 'وكيل اختبار',
            'email' => 'dealer@example.com',
            'password' => bcrypt('Dealer@123'),
            'email_verified_at' => $emailVerified ? now() : null,
            'phone' => '+967777123456',
            'user_type' => 'car_dealer',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('verified_users')->insert([
            'user_id' => $userId,
            'request_status' => $status,
            'rejection_reason' => $status === 'rejected' ? 'وثيقة غير واضحة' : null,
        ]);
        DB::table('car_dealers')->insert(['user_id' => $userId]);
        DB::table('showrooms')->insert([
            'showroom_name' => 'معرض الاختبار',
            'showroom_location' => 'صنعاء',
            'commercial_registration_number' => 'DEALER-TEST-001',
            'showroom_address' => 'صنعاء',
            'user_id' => $userId,
        ]);

        return $userId;
    }

    private function createAdmin(): \App\Models\User
    {
        $admin = new \App\Models\User([
            'name' => 'Admin Test',
            'email' => 'admin-test@example.com',
            'password' => 'Admin@123',
            'phone' => '+967777000001',
            'status' => 'active',
        ]);
        $admin->forceFill(['user_type' => 'admin']);
        $admin->save();
        DB::table('admins')->insert([
            'admin_id' => $admin->id,
            'permission_level' => 'super_admin',
        ]);

        return $admin;
    }

    private function registrationData(): array
    {
        return [
            'name' => 'معرض الاختبار',
            'registration' => 'DEALER-TEST-001',
            'phone' => '777123456',
            'email' => 'dealer-registration@example.com',
            'password' => 'Dealer@123',
            'address' => 'صنعاء - شارع الاختبار',
            'store_image' => $this->fakePng('showroom.png'),
            'documents' => [
                'identity' => $this->fakePng('identity.png'),
                'commercial_register' => UploadedFile::fake()->create('register.pdf', 20, 'application/pdf'),
                'agency_license' => UploadedFile::fake()->create('agency.pdf', 20, 'application/pdf'),
                'premises_proof' => UploadedFile::fake()->create('premises.pdf', 20, 'application/pdf'),
            ],
        ];
    }

    private function verificationUrlFor(string $email): string
    {
        $url = null;
        Mail::assertSent(Mailable::class, function (Mailable $mail) use ($email, &$url): bool {
            if (! $mail->hasTo($email)) {
                return false;
            }

            preg_match('~href="([^"]*car-dealer/email/verify[^"]*)"~', $mail->render(), $matches);
            $url = isset($matches[1]) ? html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5) : null;

            return is_string($url);
        });

        $this->assertIsString($url);

        return $url;
    }

    private function fakePng(string $name): UploadedFile
    {
        $bytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGNgYAAAAAMAASsJTYQAAAAASUVORK5CYII=',
            true
        );

        return UploadedFile::fake()->createWithContent($name, $bytes ?: '');
    }
}
