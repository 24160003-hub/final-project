<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarDealerRegistrationController;
use App\Http\Controllers\Api\CarDealerCarController;
use App\Http\Controllers\Api\CarDealerBookingController;
use App\Http\Controllers\Api\CarDealerChatController;
use App\Http\Controllers\Api\CarDealerAccountController;
use App\Http\Controllers\Api\ServiceProviderFacilityController;
use App\Http\Controllers\Api\ServiceProviderProfileController;
use App\Http\Controllers\Api\ServiceProviderAccountSettingsController;
use App\Http\Controllers\Api\ServiceProviderRegistrationController;
use App\Http\Controllers\Api\Customer\CustomerAuthController;
use App\Http\Controllers\Api\Customer\CustomerBookingController;
use App\Http\Controllers\Api\Customer\CustomerCarCatalogController;
use App\Http\Controllers\Api\Customer\CustomerChargingStationController;
use App\Http\Controllers\Api\Customer\CustomerChatController;
use App\Http\Controllers\Api\Customer\CustomerFavoriteController;
use App\Http\Controllers\Api\Customer\CustomerNotificationController;
use App\Http\Controllers\Api\Customer\CustomerRatingController;
use App\Http\Controllers\Api\Customer\CustomerServiceDirectoryController;
use App\Http\Controllers\Api\Customer\CustomerVehicleController;
use App\Http\Controllers\Api\StationOwner\StationOwnerAuthController;
use App\Http\Controllers\Api\StationOwner\StationOwnerController;
use App\Http\Controllers\Api\AiAssistantController;
use App\Http\Middleware\TrackReportEvent;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/service-providers', [ServiceProviderRegistrationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('api.service-providers.store');


Route::post('/car-dealers', [CarDealerRegistrationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('api.car-dealers.store');

Route::post('/car-dealers/email/resend', [CarDealerRegistrationController::class, 'resendVerification'])
    ->middleware('throttle:3,60')
    ->name('api.car-dealers.email.resend');

Route::post('/service-providers/email/resend', [ServiceProviderRegistrationController::class, 'resendVerification'])
    ->middleware('throttle:3,60')
    ->name('api.service-providers.email.resend');

Route::get('/car-dealers/availability', [CarDealerAccountController::class, 'publicAvailability'])
    ->middleware('throttle:60,1')
    ->name('api.car-dealers.availability');

Route::prefix('auth')->name('api.auth.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::get('/car-dealer/me', [AuthController::class, 'carDealerMe'])->name('car-dealer.me');
        Route::prefix('/car-dealer')->name('car-dealer.')->middleware('car-dealer.eligible')->group(function () {
            Route::get('/profile', [CarDealerAccountController::class, 'profile'])->name('profile.show');
            Route::match(['patch', 'post'], '/profile', [CarDealerAccountController::class, 'updateProfile'])->name('profile.update');
            Route::get('/showrooms', [CarDealerAccountController::class, 'showrooms'])->name('showrooms.index');
            Route::post('/showrooms', [CarDealerAccountController::class, 'createShowroom'])->name('showrooms.store');
            Route::match(['patch', 'post'], '/showrooms/{showroomId}', [CarDealerAccountController::class, 'updateShowroom'])->whereNumber('showroomId')->name('showrooms.update');
            Route::patch('/showrooms/{showroomId}/availability', [CarDealerAccountController::class, 'updateShowroomAvailability'])->whereNumber('showroomId')->name('showrooms.availability');
            Route::delete('/showrooms/{showroomId}', [CarDealerAccountController::class, 'deleteShowroom'])->whereNumber('showroomId')->name('showrooms.destroy');
            Route::get('/showrooms/{showroomId}/image', [CarDealerAccountController::class, 'showroomImage'])->whereNumber('showroomId')->name('showrooms.image');
            Route::get('/showrooms/{showroomId}/documents/{documentId}', [CarDealerAccountController::class, 'showroomDocumentFile'])->whereNumber('showroomId')->whereNumber('documentId')->name('showrooms.documents.file');
            Route::get('/verification-documents', [CarDealerAccountController::class, 'documents'])->name('verification-documents.index');
            Route::post('/verification-documents', [CarDealerAccountController::class, 'replaceDocuments'])->middleware('throttle:5,10')->name('verification-documents.update');
            Route::get('/verification-documents/{documentId}/file', [CarDealerAccountController::class, 'documentFile'])->whereNumber('documentId')->name('verification-documents.file');
            Route::get('/notifications', [CarDealerAccountController::class, 'notifications'])->name('notifications.index');
            Route::get('/ratings', [CarDealerAccountController::class, 'ratings'])->name('ratings.index');
            Route::post('/ratings/platform', [CarDealerAccountController::class, 'ratePlatform'])->middleware('throttle:5,10')->name('ratings.platform');
            Route::get('/settings', [CarDealerAccountController::class, 'settings'])->name('settings.show');
            Route::patch('/settings', [CarDealerAccountController::class, 'updateSettings'])->name('settings.update');
        });
        Route::prefix('/car-dealer/cars')->name('car-dealer.cars.')->middleware('car-dealer.eligible')->group(function () {
            Route::get('/', [CarDealerCarController::class, 'index'])->name('index');
            Route::post('/', [CarDealerCarController::class, 'store'])->middleware('throttle:10,1')->name('store');
            Route::get('/{carId}', [CarDealerCarController::class, 'show'])->whereNumber('carId')->name('show');
            Route::patch('/{carId}/availability', [CarDealerCarController::class, 'availability'])->whereNumber('carId')->name('availability');
            Route::match(['put', 'post'], '/{carId}', [CarDealerCarController::class, 'update'])->whereNumber('carId')->name('update');
            Route::delete('/{carId}', [CarDealerCarController::class, 'destroy'])->whereNumber('carId')->name('destroy');
            Route::get('/{carId}/images/{imageId}', [CarDealerCarController::class, 'image'])->whereNumber('carId')->whereNumber('imageId')->name('images.show');
        });
        Route::prefix('/car-dealer/bookings')->name('car-dealer.bookings.')->middleware('car-dealer.eligible')->group(function () {
            Route::get('/', [CarDealerBookingController::class, 'index'])->name('index');
            Route::get('/{bookingId}', [CarDealerBookingController::class, 'show'])->whereNumber('bookingId')->name('show');
            Route::patch('/{bookingId}/status', [CarDealerBookingController::class, 'updateStatus'])->whereNumber('bookingId')->name('status');
        });
        Route::prefix('/car-dealer/chats')->name('car-dealer.chats.')->middleware('car-dealer.eligible')->group(function () {
            Route::get('/', [CarDealerChatController::class, 'index'])->name('index');
            Route::get('/{roomId}', [CarDealerChatController::class, 'show'])->whereNumber('roomId')->name('show');
            Route::post('/{roomId}/messages', [CarDealerChatController::class, 'send'])
                ->whereNumber('roomId')->middleware('throttle:30,1')->name('messages.store');
        });
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/service-provider/profile', [ServiceProviderProfileController::class, 'show'])
            ->middleware('provider.eligible')
            ->name('service-provider.profile.show');
        Route::get('/service-provider/profile/image', [ServiceProviderProfileController::class, 'image'])
            ->middleware('provider.eligible')
            ->name('service-provider.profile.image');
        Route::patch('/service-provider/profile', [ServiceProviderProfileController::class, 'update'])
            ->middleware('provider.eligible')
            ->name('service-provider.profile.update');
        Route::get('/service-provider/settings', [ServiceProviderAccountSettingsController::class, 'settings'])
            ->middleware('provider.eligible')->name('service-provider.settings.show');
        Route::patch('/service-provider/settings', [ServiceProviderAccountSettingsController::class, 'updateSettings'])
            ->middleware('provider.eligible')->name('service-provider.settings.update');
        Route::get('/service-provider/verification-documents', [ServiceProviderAccountSettingsController::class, 'documents'])
            ->name('service-provider.verification-documents.index');
        Route::post('/service-provider/verification-documents', [ServiceProviderAccountSettingsController::class, 'updateDocuments'])
            ->middleware('throttle:5,10')->name('service-provider.verification-documents.update');
        Route::get('/service-provider/verification-documents/{documentId}/file', [ServiceProviderAccountSettingsController::class, 'documentFile'])
            ->whereNumber('documentId')->name('service-provider.verification-documents.file');
        Route::get('/service-provider/notifications', [ServiceProviderFacilityController::class, 'notifications'])
            ->middleware('provider.eligible')
            ->name('service-provider.notifications.index');
        Route::get('/service-provider/ratings', [ServiceProviderFacilityController::class, 'providerRatings'])
            ->middleware('provider.eligible')->name('service-provider.ratings.index');
        Route::post('/service-provider/ratings/platform', [ServiceProviderFacilityController::class, 'ratePlatform'])
            ->middleware('provider.eligible')->middleware('throttle:5,10')->name('service-provider.ratings.platform');
        Route::prefix('/service-provider/facilities')->name('service-provider.facilities.')->middleware('provider.eligible')->group(function () {
            Route::get('/', [ServiceProviderFacilityController::class, 'index'])->name('index');
            Route::post('/', [ServiceProviderFacilityController::class, 'store'])->middleware('throttle:10,1')->name('store');
            Route::get('/{facilityId}/image', [ServiceProviderFacilityController::class, 'image'])->whereNumber('facilityId')->name('image');
            Route::get('/{facilityId}/documents/{documentId}', [ServiceProviderFacilityController::class, 'document'])->whereNumber('facilityId')->whereNumber('documentId')->name('documents.show');
            Route::get('/{facilityId}', [ServiceProviderFacilityController::class, 'show'])->whereNumber('facilityId')->name('show');
            Route::patch('/{facilityId}/availability', [ServiceProviderFacilityController::class, 'updateAvailability'])->whereNumber('facilityId')->name('availability');
            Route::patch('/{facilityId}', [ServiceProviderFacilityController::class, 'update'])->whereNumber('facilityId')->name('update');
            Route::delete('/{facilityId}', [ServiceProviderFacilityController::class, 'destroy'])->whereNumber('facilityId')->name('destroy');
        });
    });
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::prefix('customer/v1')->name('api.customer.')->group(function () {
    Route::get('/currency-rates', fn () => response()->json(['data' => app(\App\Models\CurrencyExchangeService::class)->current()]))->name('currency-rates');
    Route::post('/register', [CustomerAuthController::class, 'register'])->name('register');
    Route::post('/login', [CustomerAuthController::class, 'login'])->name('login');
    Route::get('/manufacturers', [CustomerVehicleController::class, 'manufacturers'])->name('manufacturers.index');
    Route::get('/models', [CustomerVehicleController::class, 'models'])->name('models.index');
    Route::get('/cars', [CustomerCarCatalogController::class, 'index'])->middleware(TrackReportEvent::class.':car_search')->name('cars.catalog');
    Route::get('/cars/{car}', [CustomerCarCatalogController::class, 'show'])->whereNumber('car')->middleware(TrackReportEvent::class.':model_detail')->name('cars.show');
    Route::get('/showrooms', [CustomerCarCatalogController::class, 'showrooms'])->name('showrooms.index');
    Route::get('/cars/{carId}/images/{imageId}', [CustomerCarCatalogController::class, 'carImage'])->whereNumber('carId')->whereNumber('imageId')->name('cars.images.show');
    Route::get('/showrooms/{showroomId}/image', [CustomerCarCatalogController::class, 'showroomImage'])->whereNumber('showroomId')->name('showrooms.image');
    Route::get('/stations/recommendations', [CustomerChargingStationController::class, 'recommend'])->middleware(['auth:sanctum', TrackReportEvent::class.':station_recommendation'])->name('stations.recommendations');
    Route::get('/stations', [CustomerChargingStationController::class, 'index'])->middleware(TrackReportEvent::class.':station_search')->name('stations.index');
    Route::get('/stations/{station}', [CustomerChargingStationController::class, 'show'])->whereNumber('station')->middleware(TrackReportEvent::class.':station_detail')->name('stations.show');
    Route::get('/facilities', [CustomerServiceDirectoryController::class, 'facilities'])->middleware(TrackReportEvent::class.':service_search')->name('facilities.index');
    Route::get('/facilities/{facility}/image', [CustomerServiceDirectoryController::class, 'facilityImage'])->whereNumber('facility')->name('facilities.image');
    Route::get('/facilities/{facility}', [CustomerServiceDirectoryController::class, 'showFacility'])->whereNumber('facility')->name('facilities.show');
    Route::get('/service-providers', [CustomerServiceDirectoryController::class, 'providers'])->middleware(TrackReportEvent::class.':service_provider_search')->name('service-providers.index');
    Route::get('/service-providers/{provider}', [CustomerServiceDirectoryController::class, 'showProvider'])->whereNumber('provider')->name('service-providers.show');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/wallet', [CustomerBookingController::class, 'wallet'])->name('wallet.show');
        Route::post('/wallet/demo-topups', [CustomerBookingController::class, 'topUp'])->middleware('throttle:5,60')->name('wallet.demo-topups');
        Route::get('/bookings', [CustomerBookingController::class, 'index'])->name('bookings.index');
        Route::post('/bookings', [CustomerBookingController::class, 'store'])->middleware('throttle:8,1')->name('bookings.store');
        Route::post('/bookings/{booking}/verify-payment', [CustomerBookingController::class, 'verify'])->whereNumber('booking')->middleware('throttle:10,1')->name('bookings.verify-payment');
        Route::post('/bookings/{booking}/resend-payment-otp', [CustomerBookingController::class, 'resend'])->whereNumber('booking')->middleware('throttle:3,5')->name('bookings.resend-payment-otp');
        Route::post('/bookings/{booking}/cancel', [CustomerBookingController::class, 'cancel'])->whereNumber('booking')->name('bookings.cancel');
        Route::post('/register/verify-otp', [CustomerAuthController::class, 'verifyRegistrationOtp'])->middleware('throttle:10,1')->name('register.verify-otp');
        Route::post('/register/resend-otp', [CustomerAuthController::class, 'resendRegistrationOtp'])->middleware('throttle:3,1')->name('register.resend-otp');
        Route::get('/me', [CustomerAuthController::class, 'show'])->name('me');
        Route::patch('/me', [CustomerAuthController::class, 'update'])->name('me.update');
        Route::put('/me/password', [CustomerAuthController::class, 'changePassword'])->name('password.update');
        Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('logout');

        Route::get('/my-cars', [CustomerVehicleController::class, 'index'])->name('cars.index');
        Route::post('/my-cars', [CustomerVehicleController::class, 'store'])->name('cars.store');
        Route::get('/my-cars/current', [CustomerVehicleController::class, 'current'])->name('cars.current');
        Route::put('/my-cars/current', [CustomerVehicleController::class, 'setCurrent'])->name('cars.current.update');
        Route::delete('/my-cars/{model}', [CustomerVehicleController::class, 'destroy'])->whereNumber('model')->name('cars.destroy');
        Route::get('/vehicles', [CustomerVehicleController::class, 'vehicles'])->name('vehicles.index');
        Route::get('/vehicles/current', [CustomerVehicleController::class, 'current'])->name('vehicles.current');
        Route::put('/vehicles/current', [CustomerVehicleController::class, 'setCurrent'])->name('vehicles.current.update');

        Route::get('/favorites', [CustomerFavoriteController::class, 'index'])->name('favorites.index');
        Route::post('/favorites', [CustomerFavoriteController::class, 'store'])->name('favorites.store');
        Route::delete('/favorites/{favorite}', [CustomerFavoriteController::class, 'destroy'])->whereNumber('favorite')->name('favorites.destroy');

        Route::get('/ratings', [CustomerRatingController::class, 'index'])->name('ratings.index');
        Route::post('/ratings', [CustomerRatingController::class, 'store'])->name('ratings.store');
        Route::put('/ratings/{rating}', [CustomerRatingController::class, 'update'])->whereNumber('rating')->name('ratings.update');

        Route::get('/chat-rooms', [CustomerChatController::class, 'index'])->name('chat-rooms.index');
        Route::post('/chat-rooms', [CustomerChatController::class, 'open'])->name('chat-rooms.open');
        Route::get('/chat-rooms/{room}/messages', [CustomerChatController::class, 'messages'])->whereNumber('room')->name('chat-rooms.messages.index');
        Route::post('/chat-rooms/{room}/messages', [CustomerChatController::class, 'send'])->whereNumber('room')->name('chat-rooms.messages.store');

        Route::get('/notifications/unread-count', [CustomerNotificationController::class, 'unreadCount'])->name('notifications.unread-count');
        Route::get('/notifications', [CustomerNotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [CustomerNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/read', [CustomerNotificationController::class, 'read'])->whereNumber('notification')->name('notifications.read');
    });
});

// Keep both spellings while older installed clients still call the typo.
Route::post('/ai-assistant/chat', [AiAssistantController::class, 'chat'])->name('api.ai-assistant.chat');
Route::post('/ai-assitant/chat', [AiAssistantController::class, 'chat'])->name('api.ai-assitant.chat');


Route::prefix('station-owner/v1')->name('api.station-owner.')->group(function () {
    Route::post('/auth/register', [StationOwnerAuthController::class, 'register'])->name('auth.register');
    Route::post('/auth/email/resend', [StationOwnerAuthController::class, 'resendVerification'])->middleware('throttle:3,60')->name('auth.email.resend');
    Route::post('/auth/login', [StationOwnerAuthController::class, 'login'])->name('auth.login');
    Route::middleware(['auth:sanctum', 'station-owner'])->group(function () {
        Route::post('/auth/logout', [StationOwnerAuthController::class, 'logout'])->name('auth.logout');
        Route::get('/application-status', [StationOwnerAuthController::class, 'status'])->name('application-status');
        Route::post('/documents', [StationOwnerAuthController::class, 'uploadDocuments'])->name('documents.store');
        Route::get('/dashboard', [StationOwnerController::class, 'dashboard'])->name('dashboard');
        Route::get('/stations', [StationOwnerController::class, 'stations'])->name('stations.index');
        Route::get('/branches', [StationOwnerController::class, 'branches'])->name('branches.index');
        Route::post('/branches', [StationOwnerController::class, 'storeBranch'])->name('branches.store');
        Route::put('/branches/{branch}', [StationOwnerController::class, 'updateBranch'])->whereNumber('branch')->name('branches.update');
        Route::delete('/branches/{branch}', [StationOwnerController::class, 'deleteBranch'])->whereNumber('branch')->name('branches.destroy');
        Route::post('/stations', [StationOwnerController::class, 'storeStation'])->name('stations.store');
        Route::post('/stations/{station}/documents', [StationOwnerController::class, 'uploadStationDocuments'])->whereNumber('station')->name('stations.documents.store');
        Route::post('/stations/{station}/submit-for-review', [StationOwnerController::class, 'submitStationForReview'])->whereNumber('station')->name('stations.submit-for-review');
        Route::get('/stations/{station}', [StationOwnerController::class, 'showStation'])->whereNumber('station')->name('stations.show');
        Route::put('/stations/{station}', [StationOwnerController::class, 'updateStation'])->whereNumber('station')->name('stations.update');
        Route::delete('/stations/{station}', [StationOwnerController::class, 'deleteStation'])->whereNumber('station')->name('stations.destroy');
        Route::patch('/stations/{station}/status', [StationOwnerController::class, 'stationStatus'])->whereNumber('station')->name('stations.status');
        Route::post('/stations/{station}/chargers', [StationOwnerController::class, 'storeCharger'])->whereNumber('station')->name('chargers.store');
        Route::put('/stations/{station}/chargers/{chargerId}', [StationOwnerController::class, 'updateCharger'])->whereNumber('station')->whereNumber('chargerId')->name('chargers.update');
        Route::delete('/stations/{station}/chargers/{chargerId}', [StationOwnerController::class, 'deleteCharger'])->whereNumber('station')->whereNumber('chargerId')->name('chargers.destroy');
        Route::patch('/stations/{station}/chargers/{chargerId}/status', [StationOwnerController::class, 'chargerStatus'])->whereNumber('station')->whereNumber('chargerId')->name('chargers.status');
        Route::get('/reviews', [StationOwnerController::class, 'reviews'])->name('reviews.index');
        Route::post('/reviews/{rating}/reply', [StationOwnerController::class, 'replyToReview'])->whereNumber('rating')->name('reviews.reply');
        Route::get('/notifications', [StationOwnerController::class, 'notifications'])->name('notifications.index');
        Route::patch('/notifications/read-all', [StationOwnerController::class, 'markAllNotificationsRead'])->name('notifications.read-all');
        Route::patch('/notifications/{notification}/read', [StationOwnerController::class, 'markNotificationRead'])->whereNumber('notification')->name('notifications.read');
        Route::get('/profile', [StationOwnerController::class, 'profile'])->name('profile.show');
        Route::put('/profile', [StationOwnerController::class, 'updateProfile'])->name('profile.update');
        Route::put('/notification-preferences', [StationOwnerController::class, 'notificationPreferences'])->name('notification-preferences.update');
    });
});
