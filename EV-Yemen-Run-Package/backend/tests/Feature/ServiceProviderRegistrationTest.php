<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Mail\Mailable;
use Tests\TestCase;

class ServiceProviderRegistrationTest extends TestCase
{
    private string $testStorageRoot;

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
        $this->testStorageRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR
            .'ev-yemen-provider-registration-'.getmypid().'-'.spl_object_id($this);
        File::ensureDirectoryExists($this->testStorageRoot);
        config(['filesystems.disks.local.root' => $this->testStorageRoot]);
        Storage::forgetDisk('local');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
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
            $table->string('provider_subtype', 40)->nullable();
        });

        Schema::create('facilities', function (Blueprint $table): void {
            $table->id('facility_id');
            $table->unsignedBigInteger('user_id');
            $table->string('facility_name');
            $table->string('facility_city')->nullable();
            $table->string('facility_address');
            $table->string('facility_location');
            $table->string('business_category')->nullable();
            $table->string('commercial_registration_number')->nullable()->unique();
            $table->string('review_status')->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
        });

        Schema::create('documents', function (Blueprint $table): void {
            $table->id('document_id');
            $table->string('document_type');
            $table->text('document_link');
            $table->string('original_name')->nullable();
            $table->date('submission_date');
            $table->unsignedBigInteger('user_id');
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
    }

    protected function tearDown(): void
    {
        Storage::disk('local')->deleteDirectory('provider-verification');
        File::deleteDirectory($this->testStorageRoot);
        Storage::forgetDisk('local');
        parent::tearDown();
    }

    public function test_registration_persists_account_documents_and_pending_review(): void
    {
        Mail::fake();
        $response = $this->post('/api/service-providers', $this->registrationData(), [
            'Accept' => 'application/json',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.role', 'service_provider')
            ->assertJsonPath('data.verification_status', 'pending')
            ->assertJsonPath('data.service_provider_status', 'pending');

        $userId = $response->json('data.user.id');
        $verifyUrl = null;
        Mail::assertSent(Mailable::class, function (Mailable $mail) use (&$verifyUrl): bool {
            if (! $mail->hasTo('provider-registration@example.com')) return false;
            preg_match('/href="([^"]*provider\/email\/verify[^"]*)"/', $mail->render(), $matches);
            $verifyUrl = isset($matches[1]) ? html_entity_decode($matches[1]) : null;
            return is_string($verifyUrl);
        });
        $this->assertNotNull($verifyUrl);
        $this->get($verifyUrl)->assertOk()->assertSee('تم تأكيد البريد الإلكتروني');
        $this->assertDatabaseHas('users', ['id' => $userId, 'email_verified_at' => now()->toDateTimeString()]);
        $this->get($verifyUrl)->assertGone();
        $this->assertDatabaseHas('verified_users', ['user_id' => $userId, 'request_status' => 'pending']);
        $this->assertDatabaseHas('users', [
            'id' => $userId,
            'phone' => '+967777123456',
            'user_type' => 'service_provider',
        ]);
        $this->assertDatabaseHas('verified_users', [
            'user_id' => $userId,
            'request_status' => 'pending',
        ]);
        $this->assertDatabaseHas('service_providers', [
            'user_id' => $userId,
            'service_provider_status' => 'pending',
            'service_type' => 'facility',
            'provider_subtype' => 'workshop_owner',
        ]);

        $this->postJson('/api/auth/login', [
            'identifier' => 'provider-registration@example.com',
            'password' => 'Provider@123',
        ])->assertForbidden()->assertJsonPath('code', 'account_inactive');
        $this->assertDatabaseHas('facilities', [
            'user_id' => $userId,
            'facility_name' => 'EV Workshop',
            'facility_city' => 'Sana’a',
            'facility_location' => '15.25,44.11',
            'commercial_registration_number' => 'CR-TEST-2026-01',
            'business_category' => 'Battery maintenance',
            'review_status' => 'pending',
        ]);
        $this->assertDatabaseCount('documents', 5);
        $this->assertSame(5, DB::table('documents')
            ->where('user_id', $userId)
            ->whereNotNull('original_name')
            ->count());
        $this->assertDatabaseHas('documents', [
            'user_id' => $userId,
            'document_type' => 'identity',
            'original_name' => 'identity.png',
        ]);
        foreach (DB::table('documents')->where('user_id', $userId)->pluck('document_link') as $path) {
            $this->assertTrue(Storage::disk('local')->exists($path));
        }

        $this->postJson('/api/auth/login', [
            'identifier' => 'provider-registration@example.com',
            'password' => 'Provider@123',
        ])->assertForbidden();
    }

    public function test_invalid_registration_is_rejected_without_creating_an_account(): void
    {
        $data = $this->registrationData();
        $data['email'] = 'not-an-email';

        $this->post('/api/service-providers', $data, [
            'Accept' => 'application/json',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('service_providers', 0);
    }

    public function test_provider_registration_does_not_require_a_workshop_or_parts_subtype(): void
    {
        Mail::fake();
        $data = $this->registrationData();
        unset($data['provider_subtype']);
        $data['email'] = 'generic-provider@example.com';
        $data['commercial_registration_number'] = 'CR-GENERIC-2026-01';

        $response = $this->post('/api/service-providers', $data, [
            'Accept' => 'application/json',
        ])->assertCreated();

        $this->assertDatabaseHas('service_providers', [
            'user_id' => $response->json('data.user.id'),
            'provider_subtype' => null,
        ]);
    }

    public function test_admin_approval_activates_the_provider_and_allows_login(): void
    {
        Mail::fake();
        $registered = $this->post('/api/service-providers', $this->registrationData(), [
            'Accept' => 'application/json',
        ])->assertCreated();
        $userId = $registered->json('data.user.id');
        $documentId = DB::table('documents')
            ->where('user_id', $userId)
            ->value('document_id');
        $this->assertSame(
            "/admin/verification/documents/{$documentId}",
            route('admin.verification.documents.show', $documentId, false)
        );

        $this->get("/admin/verification/documents/{$documentId}")
            ->assertRedirect('/admin/login');

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin-registration@example.com',
            'password' => 'Admin@12345',
            'phone' => '7700000999',
            'status' => 'active',
        ]);
        $admin->forceFill(['user_type' => 'admin'])->save();
        DB::table('admins')->insert([
            'admin_id' => $admin->id,
            'permission_level' => 'super_admin',
        ]);

        $this->actingAs($admin)
            ->patch("/admin/verification/{$userId}/status", [
                'request_status' => 'approved',
            ])
            ->assertRedirect();
        Mail::assertSent(Mailable::class, fn (Mailable $mail) => $mail->hasTo('provider-registration@example.com') && str_contains($mail->subject, 'الموافقة'));
        $this->actingAs($admin)->patch("/admin/verification/{$userId}/status", ['request_status' => 'approved'])->assertRedirect();
        Mail::assertSentCount(2);

        $imagePath = DB::table('documents')
            ->where('document_id', $documentId)
            ->value('document_link');
        $pngBytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/eXcAAAAASUVORK5CYII=',
            true
        );
        $this->assertIsString($pngBytes);
        Storage::disk('local')->put($imagePath, $pngBytes);
        DB::table('documents')->where('document_id', $documentId)->update([
            'document_link' => '/storage/app/private/'.$imagePath,
        ]);

        $imageResponse = $this->actingAs($admin)
            ->get("/admin/verification/documents/{$documentId}");
        $imageResponse->assertOk()
            ->assertHeader('content-type', 'image/png')
            ->assertHeader('content-disposition', 'inline; filename=identity.png');
        $this->assertSame($pngBytes, $imageResponse->streamedContent());

        $pdfBytes = "%PDF-1.4\nverification document\n%%EOF";
        $pdfPath = "provider-verification/{$userId}/verification.pdf";
        Storage::disk('local')->put($pdfPath, $pdfBytes);
        $pdfDocumentId = DB::table('documents')->insertGetId([
            'user_id' => $userId,
            'document_type' => 'activity_license',
            'document_link' => $pdfPath,
            'original_name' => 'verification.pdf',
            'submission_date' => now()->toDateString(),
        ], 'document_id');
        $pdfResponse = $this->actingAs($admin)
            ->get("/admin/verification/documents/{$pdfDocumentId}");
        $pdfResponse->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename=verification.pdf');
        $this->assertSame($pdfBytes, $pdfResponse->streamedContent());

        $this->assertDatabaseHas('service_providers', [
            'user_id' => $userId,
            'service_provider_status' => 'active',
        ]);

        $this->postJson('/api/auth/login', [
            'identifier' => 'provider-registration@example.com',
            'password' => 'Provider@123',
        ])->assertForbidden()->assertJsonPath('code', 'email_not_verified');
        User::whereKey($userId)->update(['email_verified_at' => now()]);

        $this->postJson('/api/auth/login', [
            'identifier' => 'provider-registration@example.com',
            'password' => 'Provider@123',
        ])->assertOk()
            ->assertJsonPath('data.user.role', 'service_provider');

        $this->actingAs($admin)->patch("/admin/verification/{$userId}/status", [
            'request_status' => 'rejected', 'rejection_reason' => 'وثيقة غير واضحة',
        ])->assertRedirect();
        Mail::assertSent(Mailable::class, fn (Mailable $mail) => $mail->hasTo('provider-registration@example.com') && str_contains($mail->render(), 'وثيقة غير واضحة'));
        $this->actingAs($admin)->patch("/admin/verification/{$userId}/status", [
            'request_status' => 'rejected', 'rejection_reason' => 'وثيقة غير واضحة',
        ])->assertRedirect();
        Mail::assertSentCount(3);
    }

    private function registrationData(): array
    {
        return [
            'name' => 'Provider Test',
            'phone' => '+967 77 712 3456',
            'email' => 'provider-registration@example.com',
            'password' => 'Provider@123',
            'business_name' => 'EV Workshop',
            'city' => 'Sana’a',
            'address' => 'Al Sabeen',
            'commercial_registration_number' => 'CR-TEST-2026-01',
            'category' => 'Battery maintenance',
            'provider_subtype' => 'workshop_owner',
            'latitude' => '15.25',
            'longitude' => '44.11',
            'store_image' => $this->fakePng('shop.png'),
            'documents' => [
                'identity' => $this->fakePng('identity.png'),
                'commercial_register' => $this->fakePng('register.png'),
                'activity_license' => $this->fakePng('license.png'),
                'premises_proof' => $this->fakePng('premises.png'),
            ],
        ];
    }

    private function fakePng(string $name): UploadedFile
    {
        return UploadedFile::fake()->create($name, 1, 'image/png');
    }
}
