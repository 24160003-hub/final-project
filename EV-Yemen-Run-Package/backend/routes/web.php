<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\ActivityNotificationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CurrencySettingsController;
use App\Http\Controllers\Admin\FacilityReviewFileController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Admin\RatingController;
use App\Http\Controllers\Admin\ServiceReviewController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VerificationController;
use App\Http\Controllers\Admin\VerificationDocumentController;
use App\Http\Controllers\Api\ServiceProviderRegistrationController;
use App\Http\Controllers\Api\StationOwner\StationOwnerAuthController;
use App\Http\Controllers\Api\CarDealerRegistrationController;
use Illuminate\Support\Facades\Route;

// الصفحة الرئيسية
Route::get('/provider/email/verify/{id}/{hash}', [ServiceProviderRegistrationController::class, 'verifyEmail'])
    ->whereNumber('id')->middleware('signed')->name('provider.email.verify');

Route::get('/car-dealer/email/verify/{id}/{hash}', [CarDealerRegistrationController::class, 'verifyEmail'])
    ->whereNumber('id')->middleware('signed')->name('car-dealer.email.verify');

Route::get('/station-owner/email/verify/{id}/{hash}', [StationOwnerAuthController::class, 'verifyEmail'])
    ->whereNumber('id')->middleware('signed')->name('station-owner.email.verify');

Route::get('/', function () {
    return view('welcome');
});

// تسجيل دخول المدير
Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])
    ->name('admin.login');

Route::post('/admin/login', [AdminAuthController::class, 'login'])
    ->name('admin.login.store');

Route::post('/logout', [AdminAuthController::class, 'logout'])
    ->name('logout');

// مسارات لوحة الإدارة
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth:web', 'admin'])
    ->group(function () {

        // لوحة المعلومات
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('/currencies', [CurrencySettingsController::class, 'index'])->name('currencies.index');
        Route::put('/currencies', [CurrencySettingsController::class, 'update'])->name('currencies.update');

        Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
        Route::get('/reports/charts', [ReportsController::class, 'charts'])->name('reports.charts');
        Route::get('/reports/export.xlsx', [ReportsController::class, 'excel'])->name('reports.excel');
        Route::get('/reports/export.pdf', [ReportsController::class, 'pdf'])->name('reports.pdf');
        // المستخدمون
        Route::get('/users', [UserController::class, 'index'])
            ->name('users.index');

        Route::get('/users/{user}', [UserController::class, 'show'])
            ->name('users.show');

        Route::put('/users/{user}', [UserController::class, 'update'])
            ->name('users.update');

        Route::patch('/users/{user}/status', [UserController::class, 'toggleStatus'])
            ->name('users.status');

        // طلبات التوثيق
        Route::get('/verification', [VerificationController::class, 'index'])
            ->name('verification.index');

        Route::get('/verification/{userId}', [VerificationController::class, 'show'])
            ->whereNumber('userId')
            ->name('verification.show');

        Route::get('/verification/documents/{documentId}', [VerificationDocumentController::class, 'show'])
            ->whereNumber('documentId')
            ->name('verification.documents.show');

        Route::patch('/verification/{userId}/status', [VerificationController::class, 'updateStatus'])
            ->name('verification.status');

        Route::get('/verification/services/{type}/{id}', [ServiceReviewController::class, 'show'])
            ->whereNumber('id')
            ->name('verification.services.show');

        Route::patch('/verification/services/{type}/{id}/status', [ServiceReviewController::class, 'updateStatus'])
            ->whereNumber('id')
            ->name('verification.services.status');

        // التقييمات والتعليقات
        Route::get('/ratings', [RatingController::class, 'index'])
            ->name('ratings.index');

        Route::delete('/ratings/{rating}', [RatingController::class, 'destroy'])
            ->name('ratings.destroy');
            
               // المراجعة
        Route::get(
            '/service-reviews/facilities/{facilityId}/image',
            [FacilityReviewFileController::class, 'image']
        )
            ->whereNumber('facilityId')
            ->name('service-reviews.facilities.image');

        Route::get(
            '/service-reviews/facilities/{facilityId}/documents/{documentId}',
            [FacilityReviewFileController::class, 'document']
        )
            ->whereNumber('facilityId')
            ->whereNumber('documentId')
            ->name('service-reviews.facilities.documents.show');

        Route::get('/service-reviews/cars/{carId}/images/{imageId}', [ServiceReviewController::class, 'carImage'])
            ->whereNumber('carId')->whereNumber('imageId')
            ->name('service-reviews.cars.images.show');

        Route::get('/service-reviews', fn () => redirect()->route('admin.verification.index'))
            ->name('service-reviews.index');

        Route::get('/service-reviews/{type}/{id}', fn (string $type, int $id) => redirect()->route(
            'admin.verification.services.show',
            ['type' => $type, 'id' => $id]
        ))
            ->whereNumber('id')
            ->name('service-reviews.show');

       Route::patch('/service-reviews/{type}/{id}/status', [ServiceReviewController::class, 'updateStatus'])
           ->name('service-reviews.status');

        // الإشعارات
        Route::get('/activity-notifications', [ActivityNotificationController::class, 'index'])
            ->name('activity-notifications.index');

        Route::post('/activity-notifications/read', [ActivityNotificationController::class, 'markRead'])
            ->name('activity-notifications.read');

        Route::resource('notifications', NotificationController::class)
            ->only(['index', 'store', 'destroy']);
    });
