<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceProviderFacilityTest extends TestCase
{
    private string $testStorageRoot;
    private string $testViewRoot;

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
            .'ev-yemen-facility-test-'.getmypid().'-'.spl_object_id($this);
        File::ensureDirectoryExists($this->testStorageRoot);
        config(['filesystems.disks.local.root' => $this->testStorageRoot]);
        Storage::forgetDisk('local');
        $this->testViewRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR
            .'ev-yemen-facility-views-'.getmypid().'-'.spl_object_id($this);
        File::ensureDirectoryExists($this->testViewRoot);
        config(['view.compiled' => $this->testViewRoot]);
        app()->forgetInstance('blade.compiler');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('phone')->nullable();
            $table->string('user_type');
            $table->string('status')->default('active');
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('verified_users', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary();
            $table->string('request_status');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
        });
        Schema::create('admins', function (Blueprint $table): void {
            $table->unsignedBigInteger('admin_id')->primary();
            $table->string('permission_level');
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
        Schema::create('car_dealers', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary();
        });
        Schema::create('documents', function (Blueprint $table): void {
            $table->id('document_id');
            $table->unsignedBigInteger('user_id');
            $table->string('document_type')->nullable();
            $table->text('document_link')->nullable();
            $table->date('submission_date')->nullable();
        });
        Schema::create('stations', function (Blueprint $table): void {
            $table->id('station_id');
            $table->unsignedBigInteger('owner_id');
            $table->string('station_name');
            $table->string('address')->nullable();
            $table->string('review_status')->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
        });
        Schema::create('showrooms', function (Blueprint $table): void {
            $table->id('showroom_id');
            $table->unsignedBigInteger('user_id');
            $table->string('showroom_name');
            $table->string('showroom_address')->nullable();
            $table->string('review_status')->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
        });
        Schema::create('models', function (Blueprint $table): void {
            $table->id('model_id');
            $table->string('model_name');
            $table->unsignedBigInteger('manufacturer_id')->nullable();
            $table->unsignedSmallInteger('manufacturing_year')->nullable();
            $table->decimal('battery_capacity', 8, 2)->nullable();
            $table->unsignedSmallInteger('range_km')->nullable();
            $table->string('charger_type')->nullable();
        });
        Schema::create('manufacturers', function (Blueprint $table): void {
            $table->id('manufacturer_id');
            $table->string('manufacturer_name');
        });
        Schema::create('cars', function (Blueprint $table): void {
            $table->id('car_id');
            $table->unsignedBigInteger('dealer_id');
            $table->unsignedBigInteger('model_id')->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->string('car_status')->nullable();
            $table->text('description')->nullable();
            $table->string('review_status')->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
        });
        Schema::create('car_images', function (Blueprint $table): void {
            $table->id('car_image_id');
            $table->unsignedBigInteger('car_id');
            $table->string('image_path');
            $table->string('original_name')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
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
            $table->string('facility_phone', 30)->nullable();
            $table->string('license_number', 100)->nullable();
            $table->text('facility_image_path')->nullable();
            $table->string('review_status')->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
        });
        Schema::create('facility_documents', function (Blueprint $table): void {
            $table->id('facility_document_id');
            $table->unsignedBigInteger('facility_id');
            $table->string('document_type', 100);
            $table->text('document_link');
            $table->string('original_name');
            $table->date('submission_date');
            $table->timestamps();
            $table->foreign('facility_id')
                ->references('facility_id')
                ->on('facilities')
                ->cascadeOnDelete();
            $table->unique(['facility_id', 'document_type']);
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
        Schema::create('notifications', function (Blueprint $table): void {
            $table->id('notification_id');
            $table->text('content');
            $table->string('notification_title', 255);
            $table->string('notification_type', 100);
            $table->dateTime('notification_time');
        });
        Schema::create('user_notifications', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('notification_id');
            $table->primary(['user_id', 'notification_id']);
        });
        Schema::create('admin_activity_notification_states', function (Blueprint $table): void {
            $table->unsignedBigInteger('admin_id')->primary();
            $table->unsignedBigInteger('last_verification_id')->default(0);
            $table->unsignedBigInteger('last_rating_id')->default(0);
            $table->unsignedBigInteger('last_notification_id')->default(0);
        });
        Schema::create('ratings', function (Blueprint $table): void {
            $table->id('rating_id');
            $table->string('rating_type');
        });
    }

    protected function tearDown(): void
    {
        Storage::disk('local')->deleteDirectory('provider-facilities');
        File::deleteDirectory($this->testStorageRoot);
        File::deleteDirectory($this->testViewRoot);
        Storage::forgetDisk('local');
        parent::tearDown();
    }

    public function test_provider_can_create_retrieve_update_and_delete_branch_with_private_files(): void
    {
        $admin = $this->makeAdmin();
        [$provider, $token] = $this->makeApprovedProvider('one');

        $created = $this->withToken($token)
            ->post('/api/auth/service-provider/facilities/', $this->branchData(), [
                'Accept' => 'application/json',
            ])
            ->assertCreated()
            ->assertJsonPath('data.branch.name', 'Branch One')
            ->assertJsonPath('data.branch.review_status', 'pending')
            ->assertJsonCount(4, 'data.branch.documents');

        $branchId = $created->json('data.branch.id');
        $this->assertSame(
            rtrim(config('app.url'), '/').'/api/auth/service-provider/facilities/'.$branchId.'/image',
            $created->json('data.branch.image_url')
        );
        $notificationId = DB::table('notifications')
            ->where('notification_type', 'branch_review')
            ->where('notification_title', 'طلب مراجعة فرع #'.$branchId)
            ->value('notification_id');
        $this->assertNotNull($notificationId);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $admin->id,
            'notification_id' => $notificationId,
        ]);
        DB::table('admin_activity_notification_states')
            ->where('admin_id', $admin->id)
            ->update(['last_verification_id' => $provider->id]);
        $this->actingAs($admin)
            ->getJson(route('admin.activity-notifications.index'))
            ->assertOk()
            ->assertJsonPath('items.0.title', 'فرع جديد بانتظار المراجعة')
            ->assertJsonPath(
                'items.0.message',
                'مزود الخدمة: Provider one | الفرع: Branch One | النوع: طلب مراجعة فرع'
            )
            ->assertJsonPath('items.0.url', route('admin.verification.services.show', [
                'type' => 'facility',
                'id' => $branchId,
            ]))
            ->assertJsonPath('unread_count', 1);

        $this->get(route('admin.verification.services.show', [
            'type' => 'facility',
            'id' => $branchId,
        ]))->assertOk();

        $this->actingAs($admin)
            ->postJson(route('admin.activity-notifications.read'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
        $this->getJson(route('admin.activity-notifications.index'))
            ->assertOk()
            ->assertJsonPath('items.0.is_unread', false)
            ->assertJsonPath('unread_count', 0);

        $storedImagePath = DB::table('facilities')->where('facility_id', $branchId)
            ->value('facility_image_path');
        $originalImage = Storage::disk('local')->get($storedImagePath);
        $adminImage = $this->get(route('admin.service-reviews.facilities.image', $branchId));
        $adminImage->assertOk()->assertHeader('content-type', 'image/png');
        $adminImageBytes = $adminImage->streamedContent();
        $this->assertSame(strlen($originalImage), strlen($adminImageBytes));
        $this->assertSame((string) strlen($originalImage), $adminImage->headers->get('content-length'));
        $this->assertSame($originalImage, $adminImageBytes);
        $this->assertStringStartsWith("\x89PNG\r\n\x1A\n", $adminImageBytes);
        $this->assertStringContainsString(
            'inline; filename=',
            (string) $adminImage->headers->get('content-disposition')
        );
        $adminDocument = $created->json('data.branch.documents.0');
        $documentPath = DB::table('facility_documents')
            ->where('facility_document_id', $adminDocument['id'])
            ->value('document_link');
        $originalDocument = Storage::disk('local')->get($documentPath);
        $adminDocumentResponse = $this->get(route('admin.service-reviews.facilities.documents.show', [
            $branchId,
            $adminDocument['id'],
        ]));
        $adminDocumentResponse->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $adminDocumentBytes = $adminDocumentResponse->streamedContent();
        $this->assertSame(strlen($originalDocument), strlen($adminDocumentBytes));
        $this->assertSame((string) strlen($originalDocument), $adminDocumentResponse->headers->get('content-length'));
        $this->assertSame($originalDocument, $adminDocumentBytes);
        $this->assertStringStartsWith('%PDF-', $adminDocumentBytes);
        $this->assertStringStartsWith(
            'inline; filename=',
            (string) $adminDocumentResponse->headers->get('content-disposition')
        );
        Auth::forgetGuards();
        $this->assertDatabaseHas('facilities', [
            'facility_id' => $branchId,
            'user_id' => $provider->id,
            'facility_phone' => '+967777123456',
            'license_number' => 'LIC-ONE',
            'review_status' => 'pending',
        ]);
        $this->assertDatabaseCount('facility_documents', 4);

        $imagePath = DB::table('facilities')->where('facility_id', $branchId)
            ->value('facility_image_path');
        $this->assertTrue(Storage::disk('local')->exists($imagePath));
        foreach (DB::table('facility_documents')->where('facility_id', $branchId)
            ->pluck('document_link') as $path) {
            $this->assertTrue(Storage::disk('local')->exists($path));
        }

        $this->withToken($token)
            ->getJson('/api/auth/service-provider/facilities/')
            ->assertOk()
            ->assertJsonPath('data.branches.0.id', $branchId)
            ->assertJsonPath('data.branches.0.phone', '+967777123456');

        $imageUrl = $created->json('data.branch.image_endpoint');
        $apiImage = $this->withToken($token)
            ->get('/api/'.$imageUrl);
        $apiImage->assertOk()->assertHeader('content-type', 'image/png');
        $apiImageBytes = $apiImage->streamedContent();
        $this->assertSame(strlen($originalImage), strlen($apiImageBytes));
        $this->assertSame((string) strlen($originalImage), $apiImage->headers->get('content-length'));
        $this->assertSame($originalImage, $apiImageBytes);
        $document = $created->json('data.branch.documents.0');
        $apiDocument = $this->withToken($token)
            ->get('/api/'.$document['download_endpoint']);
        $apiDocument->assertOk()->assertHeader('content-type', 'application/pdf');
        $apiDocumentBytes = $apiDocument->streamedContent();
        $this->assertSame(strlen($originalDocument), strlen($apiDocumentBytes));
        $this->assertSame((string) strlen($originalDocument), $apiDocument->headers->get('content-length'));
        $this->assertSame($originalDocument, $apiDocumentBytes);

        $updated = $this->withToken($token)
            ->post('/api/auth/service-provider/facilities/'.$branchId, [
                '_method' => 'PATCH',
                'name' => 'Branch Updated',
                'city' => 'Aden',
                'address' => 'Crater',
                'phone' => '+967777987654',
                'commercial_registration_number' => 'CR-BRANCH-UPDATED',
                'license_number' => 'LIC-UPDATED',
                'latitude' => '12.8',
                'longitude' => '45.0',
                'image' => $this->fakeImage('updated.png'),
                'documents' => [
                    'identity' => UploadedFile::fake()->create('new-id.pdf', 1, 'application/pdf'),
                ],
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.branch.name', 'Branch Updated')
            ->assertJsonPath('data.branch.city', 'Aden')
            ->assertJsonPath('data.branch.review_status', 'pending');

        $this->assertDatabaseHas('facilities', [
            'facility_id' => $branchId,
            'facility_name' => 'Branch Updated',
            'facility_phone' => '+967777987654',
        ]);
        $this->assertDatabaseCount('facility_documents', 4);
        $this->assertFalse(Storage::disk('local')->exists($imagePath));
        $newImagePath = DB::table('facilities')->where('facility_id', $branchId)
            ->value('facility_image_path');
        $this->assertTrue(Storage::disk('local')->exists($newImagePath));

        $this->withToken($token)
            ->deleteJson('/api/auth/service-provider/facilities/'.$branchId)
            ->assertOk();

        $this->assertDatabaseMissing('facilities', ['facility_id' => $branchId]);
        $this->assertSame(1, DB::table('notifications')
            ->where('notification_type', 'branch_review')
            ->where('notification_title', 'طلب مراجعة فرع #'.$branchId)
            ->count());
        $this->assertDatabaseCount('facility_documents', 0);
        $this->assertFalse(Storage::disk('local')->exists($newImagePath));
        $this->withToken($token)
            ->getJson('/api/auth/service-provider/facilities/')
            ->assertOk()->assertJsonCount(0, 'data.branches');
    }

    public function test_admin_file_routes_resolve_legacy_paths_and_reject_unauthorized_users(): void
    {
        $admin = $this->makeAdmin();
        [$provider, $token] = $this->makeApprovedProvider('legacy-files');
        $branchData = $this->branchData();
        $branchData['image'] = $this->fakeJpeg('branch.jpeg');
        $branchData['documents']['identity'] = $this->fakeImage('identity-image.png');
        $branchData['documents']['premises_proof'] = $this->fakeWebp('premises.webp');
        $created = $this->withToken($token)
            ->post('/api/auth/service-provider/facilities', $branchData, [
                'Accept' => 'application/json',
            ])
            ->assertCreated();
        $branchId = $created->json('data.branch.id');
        $documentId = DB::table('facility_documents')
            ->where('facility_id', $branchId)
            ->where('document_type', 'identity')
            ->value('facility_document_id');
        $pdfDocumentId = DB::table('facility_documents')
            ->where('facility_id', $branchId)
            ->where('document_type', 'commercial_register')
            ->value('facility_document_id');
        $webpDocumentId = DB::table('facility_documents')
            ->where('facility_id', $branchId)
            ->where('document_type', 'premises_proof')
            ->value('facility_document_id');
        $imagePath = DB::table('facilities')->where('facility_id', $branchId)
            ->value('facility_image_path');
        $originalImage = Storage::disk('local')->get($imagePath);
        $documentPath = DB::table('facility_documents')
            ->where('facility_document_id', $documentId)
            ->value('document_link');

        DB::table('facilities')->where('facility_id', $branchId)->update([
            'facility_image_path' => '/storage/app/private/'.$imagePath,
        ]);
        DB::table('facility_documents')->where('facility_document_id', $documentId)->update([
            'document_link' => 'app/private/'.$documentPath,
        ]);

        $this->withToken($token)
            ->get('/api/auth/service-provider/facilities/'.$branchId.'/image')
            ->assertOk()
            ->assertHeader('content-type', 'image/jpeg');
        $this->withToken($token)
            ->get('/api/auth/service-provider/facilities/'.$branchId.'/documents/'.$documentId)
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
        $apiWebpResponse = $this->withToken($token)
            ->get('/api/auth/service-provider/facilities/'.$branchId.'/documents/'.$webpDocumentId);
        $apiWebpResponse->assertOk()->assertHeader('content-type', 'image/webp');

        $adminImage = $this->actingAs($admin)
            ->get(route('admin.service-reviews.facilities.image', $branchId));
        $adminImage->assertOk()->assertHeader('content-type', 'image/jpeg');
        $this->assertSame($originalImage, $adminImage->streamedContent());
        $this->assertStringStartsWith("\xFF\xD8\xFF", $adminImage->streamedContent());
        Auth::forgetGuards();
        $apiImage = $this->withToken($token)
            ->get('/api/auth/service-provider/facilities/'.$branchId.'/image');
        $apiImage->assertOk()->assertHeader('content-type', 'image/jpeg');
        $this->assertSame($originalImage, $apiImage->streamedContent());
        $adminDocumentResponse = $this->actingAs($admin)->get(route('admin.service-reviews.facilities.documents.show', [
            $branchId,
            $documentId,
        ]));
        $adminDocumentResponse->assertOk()
            ->assertHeader('content-type', 'image/png');
        $this->assertStringStartsWith(
            'inline; filename=',
            (string) $adminDocumentResponse->headers->get('content-disposition')
        );
        $this->get(route('admin.service-reviews.facilities.documents.show', [
            $branchId,
            $pdfDocumentId,
        ]))->assertOk()->assertHeader('content-type', 'application/pdf');
        $webpPath = DB::table('facility_documents')
            ->where('facility_document_id', $webpDocumentId)
            ->value('document_link');
        $webpBytes = Storage::disk('local')->get($webpPath);
        $webpResponse = $this->get(route('admin.service-reviews.facilities.documents.show', [
            $branchId,
            $webpDocumentId,
        ]));
        $webpResponse->assertOk()->assertHeader('content-type', 'image/webp');
        $this->assertSame($webpBytes, $webpResponse->streamedContent());
        Auth::forgetGuards();
        $apiWebpBytes = $this->withToken($token)
            ->get('/api/auth/service-provider/facilities/'.$branchId.'/documents/'.$webpDocumentId);
        $apiWebpBytes->assertOk()->assertHeader('content-type', 'image/webp');
        $this->assertSame($webpBytes, $apiWebpBytes->streamedContent());

        $detailPage = $this->actingAs($admin)
            ->withServerVariables([
                'HTTP_HOST' => 'admin-panel.example.test',
                'HTTPS' => 'on',
            ])
            ->get('/admin/verification/services/facility/'.$branchId);
        $detailPage->assertOk()
            ->assertSee(
                'src="/admin/service-reviews/facilities/'.$branchId.'/image"',
                false
            )
            ->assertSee(
                'href="/admin/service-reviews/facilities/'.$branchId.'/documents/'.$documentId.'"',
                false
            )
            ->assertSee('src="data:image/png;base64,', false);

        DB::table('facility_documents')->where('facility_document_id', $documentId)->update([
            'document_link' => 'provider-facilities/missing-legacy-file.pdf',
        ]);
        $this->actingAs($admin)->get(route('admin.service-reviews.facilities.documents.show', [
            $branchId,
            $documentId,
        ]))->assertNotFound()->assertSee('تعذر فتح مستند الفرع');

        Auth::forgetGuards();
        $this->get(route('admin.service-reviews.facilities.documents.show', [
            $branchId,
            $documentId,
        ]))->assertForbidden();
        $this->actingAs($provider)
            ->get(route('admin.service-reviews.facilities.documents.show', [
                $branchId,
                $documentId,
            ]))->assertForbidden();
    }

    public function test_provider_can_upload_webp_facility_image_without_changing_its_bytes(): void
    {
        [, $token] = $this->makeApprovedProvider('webp-image');
        $data = $this->branchData();
        $data['image'] = $this->fakeWebp('branch.webp');

        $created = $this->withToken($token)
            ->post('/api/auth/service-provider/facilities', $data, [
                'Accept' => 'application/json',
            ])
            ->assertCreated();
        $branchId = $created->json('data.branch.id');
        $imagePath = DB::table('facilities')->where('facility_id', $branchId)
            ->value('facility_image_path');
        $originalBytes = Storage::disk('local')->get($imagePath);
        $response = $this->withToken($token)
            ->get('/api/auth/service-provider/facilities/'.$branchId.'/image');

        $response->assertOk()->assertHeader('content-type', 'image/webp');
        $this->assertSame(strlen($originalBytes), strlen($response->streamedContent()));
        $this->assertSame($originalBytes, $response->streamedContent());
    }

    public function test_provider_cannot_access_another_providers_branch(): void
    {
        [$owner, $ownerToken] = $this->makeApprovedProvider('owner');
        [, $otherToken] = $this->makeApprovedProvider('other');
        $branch = $owner->verifiedUser->serviceProvider->facilities()->create([
            'facility_name' => 'Private Branch',
            'facility_city' => 'Sana’a',
            'facility_address' => 'Address',
            'facility_location' => '15.2,44.1',
            'review_status' => 'approved',
        ]);
        $this->assertDatabaseHas('facilities', [
            'facility_id' => $branch->facility_id,
            'user_id' => $owner->id,
        ]);
        $this->assertSame(
            1,
            $owner->verifiedUser->serviceProvider->facilities()->count()
        );

        $this->assertDatabaseHas('facilities', [
            'facility_id' => $branch->facility_id,
            'user_id' => $owner->id,
        ]);
        $this->withToken($otherToken)
            ->getJson('/api/auth/service-provider/facilities/'.$branch->facility_id)
            ->assertNotFound();
    }

    public function test_admin_feed_lists_more_than_two_branch_review_notifications(): void
    {
        $admin = $this->makeAdmin();
        [$provider, $token] = $this->makeApprovedProvider('notification-feed');
        DB::table('admin_activity_notification_states')
            ->where('admin_id', $admin->id)
            ->update(['last_verification_id' => $provider->id]);

        for ($index = 1; $index <= 3; $index++) {
            $data = $this->branchData();
            $data['name'] = 'Feed Branch '.$index;
            $data['commercial_registration_number'] = 'CR-FEED-'.$index;

            $this->withToken($token)
                ->post('/api/auth/service-provider/facilities', $data, [
                    'Accept' => 'application/json',
                ])
                ->assertCreated();
        }

        $this->actingAs($admin)
            ->getJson(route('admin.activity-notifications.index'))
            ->assertOk()
            ->assertJsonCount(3, 'items')
            ->assertJsonPath('unread_count', 3);
    }

    public function test_unified_verification_queue_includes_accounts_and_service_branches(): void
    {
        $admin = $this->makeAdmin();
        $accountOwner = User::query()->forceCreate([
            'name' => 'Unified Pending Account',
            'email' => 'unified-pending@example.test',
            'phone' => '7700000098',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => 'Customer@123',
        ]);
        DB::table('verified_users')->insert([
            'user_id' => $accountOwner->id,
            'request_status' => 'pending',
        ]);

        [, $token] = $this->makeApprovedProvider('unified-queue');
        $data = $this->branchData();
        $data['commercial_registration_number'] = 'CR-UNIFIED-QUEUE';
        $branch = $this->withToken($token)
            ->post('/api/auth/service-provider/facilities', $data, [
                'Accept' => 'application/json',
            ])
            ->assertCreated();
        $branchId = $branch->json('data.branch.id');
        $serviceRows = app(\App\Http\Controllers\Admin\ServiceReviewController::class)
            ->queueItems('pending', '');
        $this->assertTrue($serviceRows->contains(fn ($row) => $row->id === $branchId));
        $queueView = app(\App\Http\Controllers\Admin\VerificationController::class)
            ->index(\Illuminate\Http\Request::create('/admin/verification', 'GET', [
                'kind' => 'all',
                'status' => 'pending',
            ]));
        $this->assertTrue(collect($queueView->getData()['requests']->items())
            ->contains(fn ($row) => $row->kind === 'service' && $row->id === $branchId));

        $this->actingAs($admin)
            ->get(route('admin.verification.index', [
                'kind' => 'all',
                'status' => 'pending',
            ]))
            ->assertOk()
            ->assertSee('Unified Pending Account')
            ->assertSee('Branch One')
            ->assertSee(route('admin.verification.services.show', [
                'type' => 'facility',
                'id' => $branchId,
            ]));
    }

    public function test_invalid_branch_phone_is_rejected_with_arabic_format_guidance(): void
    {
        [, $token] = $this->makeApprovedProvider('invalid-phone');
        $data = $this->branchData();
        $data['phone'] = 'phone777123456';

        $this->withToken($token)
            ->post('/api/auth/service-provider/facilities', $data, [
                'Accept' => 'application/json',
            ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.phone.0',
                'أدخل رقم هاتف يمني صحيحاً يبدأ بـ 7 ويتكون من 9 أرقام، مثل 777123456 أو +967777123456.'
            );
    }

    private function makeApprovedProvider(string $suffix): array
    {
        $user = User::query()->forceCreate([
            'name' => 'Provider '.$suffix,
            'email' => $suffix.'@example.test',
            'phone' => '77000000'.substr(md5($suffix), 0, 2),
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
        ]);
        $token = $user->createToken('facility-test', ['service-provider'])->plainTextToken;

        return [$user, $token];
    }

    private function makeAdmin(): User
    {
        $admin = User::query()->forceCreate([
            'name' => 'Test Admin',
            'email' => 'admin@example.test',
            'phone' => '7700000099',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => 'Admin@12345',
        ]);
        DB::table('admins')->insert([
            'admin_id' => $admin->id,
            'permission_level' => 'full',
        ]);
        DB::table('admin_activity_notification_states')->insert([
            'admin_id' => $admin->id,
            'last_verification_id' => 0,
            'last_rating_id' => 0,
            'last_notification_id' => 0,
        ]);

        return $admin;
    }

    private function branchData(): array
    {
        return [
            'name' => 'Branch One',
            'city' => 'Sana’a',
            'address' => 'Old City',
            'phone' => '777123456',
            'commercial_registration_number' => 'CR-BRANCH-ONE',
            'license_number' => 'LIC-ONE',
            'latitude' => '15.25',
            'longitude' => '44.11',
            'image' => $this->fakeImage('branch.png'),
            'documents' => [
                'identity' => $this->fakePdf('id.pdf'),
                'commercial_register' => $this->fakePdf('register.pdf'),
                'activity_license' => $this->fakePdf('license.pdf'),
                'premises_proof' => $this->fakePdf('premises.pdf'),
            ],
        ];
    }

    private function fakePdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\nxref\n0 1\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n"
        );
    }

    private function fakeJpeg(string $name): UploadedFile
    {
        $jpeg = base64_decode(
            '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAYEBQYFBAYGBQYHBwYIChAKCgkJChQODwwQFxQYGBcUFhYaHSUfGhsjHBYWICwgIyYnKSopKSopKSj/2wBDAQYHBwoIChMKChMoGhYaKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCj/wAARCAABAAEDASIAAhEBAxEB/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVWV1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTk6Slpqeoqaqys7S1tre4ubrCw8TExcjJytLT1NXW19jZ2uHi4+Tl5ufo6erx8vP09fb3+Pn6/8QAHwEAAwEBAQEBAQEBAQAAAAAAAAECAwQFBgcICQoL/8QAtREAAgECBAQDBAcFBAQAAQJ3AAECAxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLRChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq8vP09fb3+Pn6/9oADAMBAAIRAxEAPwDkqKKK+XP3g//Z',
            true
        );

        return UploadedFile::fake()->createWithContent($name, $jpeg ?: 'jpeg');
    }

    private function fakeWebp(string $name): UploadedFile
    {
        $webp = base64_decode(
            'UklGRjgAAABXRUJQVlA4ICwAAACQAQCdASoBAAEAAUAmJaACdLoAA5gA/t+APXwBT1R/909f9yAf9kA/koAAAA==',
            true
        );

        return UploadedFile::fake()->createWithContent($name, $webp ?: 'webp');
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
