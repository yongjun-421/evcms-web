<?php

use Illuminate\Support\Facades\Route;

Route::post('/wallet/stripe-webhook', \App\Http\Controllers\Api\V1\StripeWalletWebhookController::class)->middleware('throttle:120,1');

Route::middleware(['auth:sanctum', \App\Http\Middleware\RequireMobileMember::class])->prefix('wallet/top-ups')->group(function () {
    Route::get('/pending', [\App\Http\Controllers\Api\V1\WalletTopUpController::class, 'pending']);
    Route::post('/', [\App\Http\Controllers\Api\V1\WalletTopUpController::class, 'create'])->middleware('throttle:10,1');
    Route::post('/{id}/check', [\App\Http\Controllers\Api\V1\WalletTopUpController::class, 'check'])->whereUuid('id')->middleware('throttle:20,1');
    Route::post('/{id}/cancel', [\App\Http\Controllers\Api\V1\WalletTopUpController::class, 'cancel'])->whereUuid('id')->middleware('throttle:10,1');
});

Route::middleware('auth:sanctum')->prefix('charging')->group(function () {
    Route::put('/budget', [\App\Http\Controllers\Api\V1\ChargingRecordsController::class, 'budget']);
    Route::get('/estimate-options/{source}/{id}', [\App\Http\Controllers\Api\V1\ChargingCostEstimateController::class, 'options'])
        ->whereIn('source', ['local', 'ocpi'])->where('id', '[A-Za-z0-9-]{1,40}')->middleware(\App\Http\Middleware\RequireMobileMember::class);
    Route::post('/cost-estimate', [\App\Http\Controllers\Api\V1\ChargingCostEstimateController::class, 'estimate'])
        ->middleware([\App\Http\Middleware\RequireMobileMember::class, 'throttle:30,1']);
    Route::post('/resolve-code', \App\Http\Controllers\Api\V1\ChargerCodeController::class)
        ->middleware([\App\Http\Middleware\RequireMobileMember::class, 'throttle:20,1']);
    Route::get('/dashboard', [\App\Http\Controllers\Api\V1\ChargingRecordsController::class, 'dashboard']);
    Route::get('/history', [\App\Http\Controllers\Api\V1\ChargingRecordsController::class, 'history']);
    Route::get('/history/{source}/{id}', [\App\Http\Controllers\Api\V1\ChargingRecordsController::class, 'show'])->whereIn('source', ['local', 'ocpi']);
});

Route::middleware('auth:sanctum')->prefix('roaming')->group(function () {
    Route::middleware(\App\Http\Middleware\RequireMobileMember::class)->prefix('reservations')->group(function () {
        Route::get('/availability', [\App\Http\Controllers\Api\V1\PartnerReservationController::class,'availability']);
        Route::get('/', [\App\Http\Controllers\Api\V1\PartnerReservationController::class,'index']);
        Route::post('/', [\App\Http\Controllers\Api\V1\PartnerReservationController::class,'store'])->middleware('throttle:10,1');
        Route::get('/{id}', [\App\Http\Controllers\Api\V1\PartnerReservationController::class,'show'])->whereUuid('id');
        Route::put('/{id}', [\App\Http\Controllers\Api\V1\PartnerReservationController::class,'update'])->whereUuid('id')->middleware('throttle:10,1');
        Route::post('/{id}/cancel', [\App\Http\Controllers\Api\V1\PartnerReservationController::class,'cancel'])->whereUuid('id')->middleware('throttle:10,1');
    });
    Route::get('/history', [\App\Http\Controllers\Api\V1\RoamingSessionController::class, 'history']);
    Route::get('/dashboard', [\App\Http\Controllers\Api\V1\RoamingSessionController::class, 'dashboard']);
    Route::match(['get', 'post'], '/queue', [\App\Http\Controllers\Api\V1\RoamingSessionController::class, 'queue']);
    Route::delete('/queue/missed/{ticket}', [\App\Http\Controllers\Api\V1\RoamingSessionController::class, 'acknowledgeMissedTurn'])->whereNumber('ticket');
    Route::delete('/queue/{ticket}', [\App\Http\Controllers\Api\V1\RoamingSessionController::class, 'queue'])->whereNumber('ticket');
    Route::get('/sessions', [\App\Http\Controllers\Api\V1\RoamingSessionController::class, 'index']);
    Route::post('/sessions', [\App\Http\Controllers\Api\V1\RoamingSessionController::class, 'start'])->middleware('throttle:6,1');
    Route::post('/rfid/sessions', [\App\Http\Controllers\Api\V1\RoamingSessionController::class, 'startWithRfid'])->middleware('throttle:6,1');
    Route::get('/sessions/{id}', [\App\Http\Controllers\Api\V1\RoamingSessionController::class, 'show'])->whereUuid('id');
    Route::get('/sessions/{id}/bill', [\App\Http\Controllers\Api\V1\RoamingSessionController::class, 'bill'])->whereUuid('id')->middleware('throttle:30,1');
    Route::post('/sessions/{id}/bill/payment', [\App\Http\Controllers\Api\V1\RoamingSessionController::class, 'payDemoBill'])->whereUuid('id')->middleware('throttle:10,1');
    Route::post('/sessions/{id}/stop', [\App\Http\Controllers\Api\V1\RoamingSessionController::class, 'stop'])->whereUuid('id')->middleware('throttle:6,1');
    Route::get('/locations', [\App\Http\Controllers\Api\V1\RoamingCatalogController::class, 'index']);
    Route::get('/locations/{id}/tariffs', [\App\Http\Controllers\Api\V1\RoamingCatalogController::class, 'show'])->whereUuid('id');
    Route::post('/refresh', [\App\Http\Controllers\Api\V1\RoamingCatalogController::class, 'refresh'])->middleware('throttle:6,1');
});

/*
|--------------------------------------------------------------------------
| Mobile API Routes
|--------------------------------------------------------------------------
|
| This file is for all mobile app specific API routes.
| All routes in this file are automatically prefixed with /api/mobile
| by the configuration in bootstrap/app.php.
|
*/

Route::get('/test', function () {
  return response()->json([
    'message' => 'Mobile API endpoint is active and responding correctly!'
  ]);
});

use App\Http\Controllers\Api\V1\Auth\MemberAuthController;

Route::prefix('auth')->group(function () {

  //throttle to control 10 request per minute
  Route::post('/login', [MemberAuthController::class, 'login'])->middleware('throttle:10,1');
  Route::post('/register', [MemberAuthController::class, 'register'])->middleware('throttle:10,1');
  Route::post('/forgot-password', [MemberAuthController::class, 'sendOtp']);
  Route::post('/reset-password', [MemberAuthController::class, 'resetWithOtp']);

  Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [MemberAuthController::class, 'logout']);
    Route::post('/auth/refreshProfile', [MemberAuthController::class, 'refreshProfile']);
  });
});

use App\Http\Controllers\Api\V1\Charging_Station\StationController;
use App\Http\Controllers\Api\V1\Charging_Station\ChargerController;
use App\Http\Controllers\Api\V1\Charging_Station\BookmarkController;

Route::get('/stations', [StationController::class, 'index']);
Route::get('/stations/{id}', [StationController::class, 'show']);
Route::get('/stations/search/{searchText}', [StationController::class, 'search']);

Route::middleware(['auth:sanctum', \App\Http\Middleware\RequireMobileMember::class])->group(function () {
  Route::get('/bookmarks', [BookmarkController::class, 'index']);
  Route::post('/bookmarks', [BookmarkController::class, 'store']);
  Route::get('/bookmarks/ocpi/{id}', [BookmarkController::class, 'partner'])->whereUuid('id');
  Route::delete('/bookmarks/{id}', [BookmarkController::class, 'destroy']);
  Route::get('/bookmarks/{memberId}/{stationId}', [BookmarkController::class, 'show']);

  Route::get('/stations/{stationId}/chargers', [ChargerController::class, 'getChargersForStation']);
  Route::get('/chargers/{id}', [ChargerController::class, 'show']);
});

use App\Http\Controllers\Api\V1\Feedback\FaqController;
use App\Http\Controllers\Api\V1\Feedback\ReviewController;
use App\Http\Controllers\Api\V1\Feedback\FeedbackController;
use App\Http\Controllers\Api\V1\Feedback\ReportController;


Route::get('/faqs', [FaqController::class, 'index']);
Route::middleware('auth:sanctum')->group(function () {
  Route::get('/reviews/{id}', [ReviewController::class, 'index']);
  Route::post('/reviews', [ReviewController::class, 'store']);
  Route::post('/feedbacks', [FeedbackController::class, 'store']);
  Route::post('/reports', [ReportController::class, 'store']);
});

use App\Http\Controllers\Api\V1\Notification\NotificationSettingController;
use App\Http\Controllers\Api\V1\Notification\NotificationController;

Route::middleware('auth:sanctum')->group(function () {
  Route::get('/notification-settings', [NotificationSettingController::class, 'getSetting']);
  Route::put('/notification-settings', [NotificationSettingController::class, 'updateSetting']);
  Route::post('/store-device-token', [NotificationSettingController::class, 'storeToken']);
  // Route::post('/notification-settings/create', [NotificationSettingController::class, 'createSetting']);
  Route::post('/send-push-notification', [NotificationController::class, 'sendPushNotification']);
});

use App\Http\Controllers\Api\V1\VehicleController;

Route::middleware(['auth:sanctum', \App\Http\Middleware\RequireMobileMember::class])->group(function () {
  Route::get('/referrals', [MemberAuthController::class, 'getReferrals']);

  // Move this line INSIDE the middleware group
  Route::get('/vehicles', [VehicleController::class, 'index']);

  Route::get('/vehicle-brands', [VehicleController::class, 'getBrands']);
  Route::get('/vehicle-models/{brandId}', [VehicleController::class, 'getModelsByBrand']);
  Route::post('/addvehicle', [VehicleController::class, 'store']);
  Route::post('/vehicles/{vehicleId}/set-default', [VehicleController::class, 'setDefault']);
  Route::put('/vehicles/{id}', [VehicleController::class, 'update']);
  Route::delete('/vehicles/{vehicleId}', [VehicleController::class, 'delete']);
});

use App\Http\Controllers\Api\V1\Reservation\ReservationController;

Route::middleware(['auth:sanctum', \App\Http\Middleware\RequireMobileMember::class])->group(function () {
  Route::get('/reservations', [ReservationController::class, 'index']);
  Route::get('/reservations/availability', [ReservationController::class, 'availability']);
  Route::get('/reservations/detail/{id}', [ReservationController::class, 'show']);
  Route::post('/reservations', [ReservationController::class, 'store']);
  Route::put('/reservations/{id}', [ReservationController::class, 'update']);
  Route::put('/reservations/{id}/cancel', [ReservationController::class, 'cancel']);
});

use App\Http\Controllers\Api\V1\Trip\TripController;
use App\Http\Controllers\Api\V1\Trip\WaypointController;

Route::middleware(['auth:sanctum', \App\Http\Middleware\RequireMobileMember::class])->group(function () {
  Route::get('/trips', [TripController::class, 'index']);
  Route::get('/trips/{tripId}/route', \App\Http\Controllers\Api\V1\Trip\SavedTripRouteController::class)->whereNumber('tripId')->middleware('throttle:6,1');
  Route::post('/trips/recommendations', \App\Http\Controllers\Api\V1\Trip\TripRecommendationController::class)->middleware('throttle:6,1');
  Route::post('/trips/directions', \App\Http\Controllers\Api\V1\Trip\NavigationRouteController::class)->middleware('throttle:6,1');
  Route::post('/trips', [TripController::class, 'store']);
  Route::post('/trips/waypoints', [WaypointController::class, 'store']);
  Route::delete('/trips/{tripId}', [TripController::class, 'delete']);
});

use App\Http\Controllers\Api\V1\ChargingSessionController;

// Charging Session Routes
Route::middleware(['auth:sanctum', \App\Http\Middleware\RequireMobileMember::class])->group(function () {
  Route::get('/sessions/dashboard', [ChargingSessionController::class, 'dashboard']);
  // Legacy routes (keeping for backward compatibility)
  Route::get('/sessions', [ChargingSessionController::class, 'index']);
  Route::get('/sessions/ongoing', [ChargingSessionController::class, 'getOngoing']);
  Route::get('/sessions/{id}', [ChargingSessionController::class, 'show'])->whereNumber('id');
  Route::post('/sessions/start', [ChargingSessionController::class, 'store']);
  Route::put('/sessions/stop', [ChargingSessionController::class, 'stop']);

  // New OCPP-compliant routes
  // GET /api/mobile/charging-sessions/active - Get user's active charging session
  Route::get('/charging-sessions/active', [ChargingSessionController::class, 'active']);

  // GET /api/mobile/charging-sessions/history - Get user's charging session history
  Route::get('/charging-sessions/history', [ChargingSessionController::class, 'history']);

  // POST /api/mobile/charging-sessions/start - Start charging remotely
  Route::post('/charging-sessions/start', [ChargingSessionController::class, 'start']);

  // POST /api/mobile/charging-sessions/stop/{id} - Stop charging remotely
  Route::post('/charging-sessions/stop/{sessionId}', [ChargingSessionController::class, 'stopRemote']);

  Route::post('/charging-sessions/finalize', [ChargingSessionController::class, 'finalize']);
});


use App\Http\Controllers\Api\V1\Member\MembershipPlanController;
use App\Http\Controllers\Api\V1\Member\MembershipTierController;
use App\Http\Controllers\Api\V1\Member\PointController;
use App\Http\Controllers\Api\V1\Member\VoucherController;

Route::middleware('auth:sanctum')->group(function () {

  Route::get('/membership-plans', [MembershipPlanController::class, 'index']);
  Route::get('/my-plan', [MembershipPlanController::class, 'myPlan']);
  Route::post('/subscribe', [MembershipPlanController::class, 'subscribe']);

  Route::get('/membership-tiers', [MembershipTierController::class, 'index']);
  Route::get('/my-tier', [MembershipTierController::class, 'myTier']);


  Route::get('/my-points', [PointController::class, 'myPoints']);
  Route::get('/point-history', [PointController::class, 'pointHistory']);

  Route::get('/vouchers/{id}', [VoucherController::class, 'getVoucherDetails']);
  Route::get('/my-vouchers', [VoucherController::class, 'myVouchers']);
  Route::get('/my-active-vouchers', [VoucherController::class, 'myActiveVouchers']);
  Route::get('/available-vouchers', [VoucherController::class, 'availableVouchers']);
  Route::post('/claim-voucher', [VoucherController::class, 'claimVoucher']);
  Route::post('/redeem-voucher', [VoucherController::class, 'redeemVoucher']);
});


use App\Http\Controllers\Api\V1\Member\PaymentController;

Route::middleware(['auth:sanctum', \App\Http\Middleware\RequireMobileMember::class])->group(function () {
  // Wallet
  Route::get('/wallet', [PaymentController::class, 'getWallet']);
  Route::post('/wallet/top-up', fn () => response()->json(['message' => 'Please use the updated wallet top-up screen. No payment was taken.'], 410));

  // Cards
  Route::get('/payment/setup-intent', [PaymentController::class, 'getSetupIntent']);
  Route::post('/payment/save-card', [PaymentController::class, 'saveCard']);
  Route::get('/payment/cards', [PaymentController::class, 'listCards']);
  Route::post('/payment/create-hold-intent', [PaymentController::class, 'createHoldIntent']);

  Route::post('/payment/default-card/{id}', [PaymentController::class, 'setDefaultCard']);
  Route::delete('/payment/delete-card/{id}', [PaymentController::class, 'deleteCard']);

  //Webview
  Route::post('/payment/create-session', fn () => response()->json(['message' => 'Please use the updated wallet top-up screen. No payment was taken.'], 410));
  Route::post('/payment/create-setup-session', [PaymentController::class, 'createSetupSession']);
  Route::post('/payment/create-hold-session', [PaymentController::class, 'createHoldSession']);
  Route::get('/payment/session/{sessionId}', [PaymentController::class, 'getSessionDetails']);
});

Route::get('/payment/success', [PaymentController::class, 'paymentSuccess']);
Route::get('/payment/cancel', [PaymentController::class, 'paymentCancel']);
