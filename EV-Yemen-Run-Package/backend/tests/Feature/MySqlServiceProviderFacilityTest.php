<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MySqlServiceProviderFacilityTest extends TestCase
{
    private string $testStorageRoot;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'mysql']);
        DB::purge('mysql');
        DB::setDefaultConnection('mysql');
        DB::connection('mysql')->beginTransaction();

        if (! DB::table('admins')->exists()) {
            $admin = User::query()->forceCreate([
                'name' => 'Temporary Facility Test Admin',
                'email' => 'facility-admin-'.bin2hex(random_bytes(8)).'@example.test',
                'user_type' => 'admin',
                'status' => 'active',
                'password' => 'Admin@12345',
            ]);
            DB::table('admins')->insert([
                'admin_id' => $admin->id,
                'permission_level' => 'full',
            ]);
        }

        $this->testStorageRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR
            .'ev-yemen-mysql-facility-'.getmypid().'-'.spl_object_id($this);
        File::ensureDirectoryExists($this->testStorageRoot);
        config(['filesystems.disks.local.root' => $this->testStorageRoot]);
        Storage::forgetDisk('local');
    }

    protected function tearDown(): void
    {
        if (DB::connection('mysql')->transactionLevel() > 0) {
            DB::connection('mysql')->rollBack();
        }
        Storage::disk('local')->deleteDirectory('provider-facilities');
        File::deleteDirectory($this->testStorageRoot);
        Storage::forgetDisk('local');
        parent::tearDown();
    }

    public function test_mysql_persists_branch_crud_and_rolls_back_test_fixture(): void
    {
        $user = User::query()->forceCreate([
            'name' => 'Temporary Facility Test Provider',
            'email' => 'facility-mysql-'.bin2hex(random_bytes(8)).'@example.test',
            'phone' => '+9677'.random_int(10000000, 99999999),
            'user_type' => 'service_provider',
            'status' => 'active',
            'password' => 'Provider@123',
            'email_verified_at' => now(),
        ]);
        DB::table('verified_users')->insert([
            'user_id' => $user->id,
            'request_status' => 'approved',
        ]);
        DB::table('service_providers')->insert([
            'user_id' => $user->id,
            'service_provider_status' => 'active',
            'service_type' => 'facility',
            'provider_subtype' => 'workshop_owner',
        ]);
        $token = $user->createToken(
            'mysql-facility-test',
            ['service-provider']
        )->plainTextToken;

        $created = $this->withToken($token)
            ->post('/api/auth/service-provider/facilities', [
                'name' => 'MySQL Branch',
                'city' => 'Sana’a',
                'address' => 'Test Street',
                'phone' => '967777123456',
                'commercial_registration_number' => 'MYSQL-'.bin2hex(random_bytes(6)),
                'license_number' => 'LIC-MYSQL',
                'latitude' => '15.25',
                'longitude' => '44.11',
                'image' => $this->fakeImage('branch.png'),
                'documents' => [
                    'identity' => UploadedFile::fake()->create('identity.pdf', 1, 'application/pdf'),
                    'commercial_register' => UploadedFile::fake()->create('register.pdf', 1, 'application/pdf'),
                    'activity_license' => UploadedFile::fake()->create('license.pdf', 1, 'application/pdf'),
                    'premises_proof' => UploadedFile::fake()->create('premises.pdf', 1, 'application/pdf'),
                ],
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.branch.review_status', 'pending')
            ->assertJsonPath('data.branch.latitude', 15.25)
            ->assertJsonPath('data.branch.longitude', 44.11)
            ->assertJsonCount(4, 'data.branch.documents');

        $branchId = $created->json('data.branch.id');
        $branchNotificationId = DB::table('notifications')
            ->where('notification_type', 'branch_review')
            ->where('notification_title', 'طلب مراجعة فرع #'.$branchId)
            ->value('notification_id');
        $this->assertNotNull($branchNotificationId);
        $this->assertGreaterThan(
            0,
            DB::table('user_notifications')
                ->where('notification_id', $branchNotificationId)
                ->count()
        );
        $this->assertDatabaseHas('facilities', [
            'facility_id' => $branchId,
            'user_id' => $user->id,
            'facility_phone' => '+967777123456',
            'facility_location' => '15.25,44.11',
        ], 'mysql');
        $this->assertSame(
            4,
            DB::table('facility_documents')->where('facility_id', $branchId)->count()
        );

        $this->withToken($token)
            ->getJson('/api/auth/service-provider/facilities')
            ->assertOk()
            ->assertJsonPath('data.branches.0.id', $branchId);

        $imageEndpoint = $created->json('data.branch.image_endpoint');
        $this->withToken($token)
            ->get('/api/'.$imageEndpoint)
            ->assertOk()
            ->assertHeader('content-type', 'image/png');

        $updated = $this->withToken($token)
            ->post('/api/auth/service-provider/facilities/'.$branchId, [
                '_method' => 'PATCH',
                'name' => 'Updated MySQL Branch',
                'city' => 'Aden',
                'address' => 'Updated Street',
                'phone' => '777987654',
                'commercial_registration_number' => 'MYSQL-UPDATED-'.bin2hex(random_bytes(5)),
                'license_number' => 'LIC-MYSQL-UPDATED',
                'latitude' => '12.8',
                'longitude' => '45.0',
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.branch.name', 'Updated MySQL Branch')
            ->assertJsonPath('data.branch.latitude', 12.8)
            ->assertJsonPath('data.branch.longitude', 45);

        $this->assertDatabaseHas('facilities', [
            'facility_id' => $branchId,
            'facility_name' => 'Updated MySQL Branch',
            'facility_phone' => '+967777987654',
            'facility_location' => '12.8,45.0',
            'review_status' => 'pending',
        ], 'mysql');
        $this->assertSame(
            1,
            DB::table('notifications')
                ->where('notification_type', 'branch_review')
                ->where('notification_title', 'طلب مراجعة فرع #'.$branchId)
                ->count()
        );

        $adminId = DB::table('admins')->value('admin_id');
        $this->assertNotNull($adminId);
        $admin = User::query()->findOrFail($adminId);
        $this->actingAs($admin)
            ->patch(route('admin.verification.services.status', [
                'type' => 'facility',
                'id' => $branchId,
            ]), ['status' => 'approved'])
            ->assertRedirect(route('admin.verification.services.show', [
                'type' => 'facility',
                'id' => $branchId,
            ]))
            ->assertSessionHas('success');
        Auth::forgetGuards();

        $this->getJson('/api/customer/v1/service-providers?q=Updated%20MySQL%20Branch')
            ->assertOk()
            ->assertJsonPath('data.0.user_id', $user->id)
            ->assertJsonPath('data.0.facilities.0.facility_location', '12.8,45.0');

        $this->withToken($token)
            ->getJson('/api/auth/service-provider/notifications')
            ->assertOk()
            ->assertJsonPath('data.notifications.0.title', 'تم اعتماد الفرع')
            ->assertJsonPath('data.notifications.0.target.type', 'facility')
            ->assertJsonPath('data.notifications.0.target.id', $branchId);

        $this->actingAs($admin)
            ->patch(route('admin.verification.services.status', [
                'type' => 'facility',
                'id' => $branchId,
            ]), ['status' => 'approved'])
            ->assertRedirect()
            ->assertSessionHas('info');
        $this->assertSame(
            1,
            DB::table('notifications')
                ->where('notification_type', 'facility_review_result')
                ->where('content', 'like', '%(رقم الفرع '.$branchId.')%')
                ->count()
        );
        Auth::forgetGuards();

        $this->withToken($token)
            ->deleteJson('/api/auth/service-provider/facilities/'.$branchId)
            ->assertOk();

        $this->assertDatabaseMissing('facilities', [
            'facility_id' => $branchId,
        ], 'mysql');
        $this->assertSame(
            0,
            DB::table('facility_documents')->where('facility_id', $branchId)->count()
        );
    }

    public function test_mysql_sends_targeted_branch_approval_and_rejection_results_once(): void
    {
        $user = User::query()->forceCreate([
            'name' => 'Temporary Review Result Provider',
            'email' => 'result-'.bin2hex(random_bytes(8)).'@example.test',
            'phone' => '+9677'.random_int(10000000, 99999999),
            'user_type' => 'service_provider',
            'status' => 'active',
            'password' => 'Provider@123',
            'email_verified_at' => now(),
        ]);
        DB::table('verified_users')->insert([
            'user_id' => $user->id,
            'request_status' => 'approved',
        ]);
        DB::table('service_providers')->insert([
            'user_id' => $user->id,
            'service_provider_status' => 'active',
            'service_type' => 'facility',
            'provider_subtype' => 'workshop_owner',
        ]);
        $token = $user->createToken('review-result-test', ['service-provider'])->plainTextToken;
        $branchIds = [];

        foreach (['approval', 'rejection'] as $suffix) {
            $created = $this->withToken($token)
                ->post('/api/auth/service-provider/facilities', $this->branchData($suffix), [
                    'Accept' => 'application/json',
                ])
                ->assertCreated();
            $branchIds[$suffix] = $created->json('data.branch.id');
        }

        $adminId = DB::table('admins')->value('admin_id');
        $this->assertNotNull($adminId);
        $admin = User::query()->findOrFail($adminId);

        $this->actingAs($admin)
            ->patch(route('admin.verification.services.status', [
                'type' => 'facility', 'id' => $branchIds['approval'],
            ]), ['status' => 'approved'])
            ->assertSessionHas('success');
        Auth::forgetGuards();

        $rejectionReason = 'صورة الترخيص غير واضحة';
        $this->actingAs($admin)
            ->patch(route('admin.verification.services.status', [
                'type' => 'facility', 'id' => $branchIds['rejection'],
            ]), [
                'status' => 'rejected',
                'rejection_reason' => $rejectionReason,
            ])
            ->assertSessionHas('success');
        Auth::forgetGuards();

        $this->withToken($token)
            ->getJson('/api/auth/service-provider/notifications')
            ->assertOk()
            ->assertJsonFragment([
                'title' => 'تم اعتماد الفرع',
                'type' => 'facility_review_result',
                'target' => ['type' => 'facility', 'id' => $branchIds['approval']],
            ])
            ->assertJsonFragment([
                'title' => 'تم رفض الفرع',
                'message' => 'تم رفض الفرع «Branch rejection» (رقم الفرع '
                    .$branchIds['rejection'].'). سبب الرفض: '.$rejectionReason,
                'type' => 'facility_review_result',
                'target' => ['type' => 'facility', 'id' => $branchIds['rejection']],
            ]);

        $this->actingAs($admin)
            ->patch(route('admin.verification.services.status', [
                'type' => 'facility', 'id' => $branchIds['rejection'],
            ]), [
                'status' => 'rejected',
                'rejection_reason' => $rejectionReason,
            ])
            ->assertSessionHas('info');
        Auth::forgetGuards();

        $this->assertSame(
            2,
            DB::table('notifications')
                ->join('user_notifications', 'notifications.notification_id', '=', 'user_notifications.notification_id')
                ->where('user_notifications.user_id', $user->id)
                ->where('notifications.notification_type', 'facility_review_result')
                ->count()
        );
    }

    private function branchData(string $suffix): array
    {
        return [
            'name' => 'Branch '.$suffix,
            'city' => 'Sana’a',
            'address' => 'Test Street',
            'phone' => '777123456',
            'commercial_registration_number' => 'CR-RESULT-'.strtoupper($suffix).'-'.bin2hex(random_bytes(4)),
            'license_number' => 'LIC-RESULT-'.$suffix,
            'latitude' => '15.25',
            'longitude' => '44.11',
            'image' => $this->fakeImage('branch-'.$suffix.'.png'),
            'documents' => [
                'identity' => UploadedFile::fake()->create('identity-'.$suffix.'.pdf', 1, 'application/pdf'),
                'commercial_register' => UploadedFile::fake()->create('register-'.$suffix.'.pdf', 1, 'application/pdf'),
                'activity_license' => UploadedFile::fake()->create('license-'.$suffix.'.pdf', 1, 'application/pdf'),
                'premises_proof' => UploadedFile::fake()->create('premises-'.$suffix.'.pdf', 1, 'application/pdf'),
            ],
        ];
    }

    private function fakeImage(string $name): UploadedFile
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/FZsAAAAASUVORK5CYII=',
            true
        );

        return UploadedFile::fake()->createWithContent($name, $png ?: 'png');
    }
}
