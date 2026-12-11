<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\Admin\Dashboard\AnalyticalController;
use App\Http\Controllers\Api\Admin\Dashboard\ChargerDataController;
use App\Http\Controllers\Api\Admin\Dashboard\UsageAnalysisController;

/*
|--------------------------------------------------------------------------
| Admin API Routes
|--------------------------------------------------------------------------
|
| This file is for all admin web portal specific API routes.
| All routes in this file are automatically prefixed with /api/admin
| by the configuration in bootstrap/app.php.
|
*/

// =================================================================
// SECTION: Public Routes
// =================================================================
// Routes in this section are public and do not require authentication.

Route::prefix('auth')->group(function () {

  // api/admin/auth/login
  $loginController = \App\Http\Controllers\Api\Admin\Auth\LoginController::class;
  Route::post('/login', [$loginController, 'login'])->middleware('throttle:10,1');

  // api/admin/auth/logout
  Route::middleware('auth:sanctum')->post('/logout', [$loginController, 'logout']);

  // api/admin/auth/forgot-password
  $passwordController = \App\Http\Controllers\Api\Admin\Auth\PasswordController::class;
  Route::post('/forgot-password', [$passwordController, 'sendResetLink'])
    ->name('password.email')
    ->middleware('throttle:10,1'); // Apply rate limiting to prevent brute-force attempts.

  Route::post('/reset-password', [$passwordController, 'resetPassword'])
    ->name('password.update')
    ->middleware('throttle:10,1'); // Apply rate limiting to prevent brute-force attempts.
});

// /api/admin/verify-new-email/{token}
Route::get('/verify-new-email/{token}', [\App\Http\Controllers\Api\Admin\ProfileController::class, 'verifyNewEmail'])
  ->name('verifyNewEmail');

// api/admin/members/setup-password
Route::post('/members/setup-password', [\App\Http\Controllers\Api\Admin\User\MemberController::class, 'setupPassword'])
  ->name('members.setup-password');

// Endpoint to accept charger metric recordings 
Route::post('record-charger-metrics', [ChargerDataController::class, 'update'])
    ->name('record-charger-metrics');

// =================================================================
// SECTION: Protected Routes
// =================================================================
// All API routes that require user authentication MUST be placed within this 'auth:sanctum' route group.
// NOTE!!!: For more complex access control use policy 

Route::middleware(['auth:sanctum', 'admin.active', 'audit'])->group(function () {
  /*
    |--------------------------------------------------------------------------
    | HOW TO USE AUTHORIZATION GATES
    |--------------------------------------------------------------------------
    |
    | To protect a route with a specific role or permission, chain the `middleware('can:gate-name')` method.
    | All available gates are defined in `app/Providers/AuthServiceProvider.php`.
    |
    | EXAMPLES:
    |
    | 1. For routes accessible only by 'root' and 'super_admin':
    |    ->middleware('can:is-root-or-super-admin')
    |
    | 2. For routes accessible only by 'super_admin' (and 'root' automatically):
    |    ->middleware('can:is-super-admin')
    |
    | 3. For routes accessible by ANY authenticated admin (root, super_admin, white_labelling_admin):
    |    (Do NOT add any 'can' middleware. The parent group's 'auth:sanctum' is enough.)
    |
    */

  // =================================================================================
  // Profile Management Routes
  // =================================================================================
  // All routes related to the currently logged-in admin's profile.
  // Protected by the `auth:sanctum` middleware.

  Route::prefix('profile')->name('profile.')->group(function () {

    Route::get('/', [\App\Http\Controllers\Api\Admin\ProfileController::class, 'show'])->name('show');
    Route::put('/', [\App\Http\Controllers\Api\Admin\ProfileController::class, 'updateDetails'])->name('updateDetails');
    Route::post('/avatar', [\App\Http\Controllers\Api\Admin\ProfileController::class, 'updateAvatar'])->name('updateAvatar');
    Route::post('/change-password', [\App\Http\Controllers\Api\Admin\ProfileController::class, 'changePassword'])->name('changePassword');
    Route::post('/request-email-change', [\App\Http\Controllers\Api\Admin\ProfileController::class, 'requestEmailChange'])->name('requestEmailChange');
  });

  // -----------------------------------------------------------------
  // Membership Management Routes
  // -----------------------------------------------------------------

  Route::put('membership-tiers/adjust-ranges', [\App\Http\Controllers\Api\Admin\Membership\MembershipTierController::class, 'adjustRanges'])
    ->name('membership-tiers.adjustRanges')
    ->middleware('can:is-root-or-super-admin');

  // --- Membership Tiers (index, store, show, update, destroy) ---
  Route::apiResource('membership-tiers', \App\Http\Controllers\Api\Admin\Membership\MembershipTierController::class)
    ->middleware('can:is-root-or-super-admin');

  // The custom route for bulk deletion.
  Route::delete('membership-tiers', [\App\Http\Controllers\Api\Admin\Membership\MembershipTierController::class, 'bulkDestroy'])
    ->middleware('can:is-root-or-super-admin');

  // --- Membership Plans (index, store, show, update, destroy) ---
  Route::apiResource('membership-plans', \App\Http\Controllers\Api\Admin\Membership\MembershipPlanController::class)
    ->middleware('can:is-root-or-super-admin');

  // The custom route for bulk deletion.
  Route::delete('membership-plans', [\App\Http\Controllers\Api\Admin\Membership\MembershipPlanController::class, 'bulkDestroy'])
    ->middleware('can:is-root-or-super-admin');

  // Tier History (List Only)
  Route::get('membership-tier-records', [\App\Http\Controllers\Api\Admin\Membership\MembershipTierRecordController::class, 'index'])
    ->middleware('can:is-root-or-super-admin');

  Route::get('membership-tier-records/stats', [\App\Http\Controllers\Api\Admin\Membership\MembershipTierRecordController::class, 'stats'])->middleware('can:is-root-or-super-admin');

  // Plan Purchase History (List & View Details)
  Route::prefix('membership-plan-records')->group(function () {
    Route::get('/stats', [\App\Http\Controllers\Api\Admin\Membership\MembershipPlanRecordController::class, 'stats']);
    // List all records
    Route::get('/', [\App\Http\Controllers\Api\Admin\Membership\MembershipPlanRecordController::class, 'index']);
    // View single record details 
    Route::get('/{membershipPlanRecord}', [\App\Http\Controllers\Api\Admin\Membership\MembershipPlanRecordController::class, 'show']);
  })->middleware('can:is-root-or-super-admin');

  // Helper for dropdown
  Route::get('all-tiers', [\App\Http\Controllers\Api\Admin\Membership\MembershipTierController::class, 'all']);
  Route::get('all-plans', [\App\Http\Controllers\Api\Admin\Membership\MembershipPlanController::class, 'all']);

  // =================================================================
  // Predictive Maintenance Routes
  // =================================================================
  Route::get('dashboard/predictive-maintenance', [\App\Http\Controllers\Api\Admin\Dashboard\PredictiveMaintenanceController::class, 'index'])
    ->middleware('can:is-root-or-super-admin');

  // =================================================================
  // Usage Analysis Module Routes
  // =================================================================
  Route::prefix('dashboard/usage-analysis')->middleware('can:is-root-or-super-admin')->group(function () {
      // Top Cards
      Route::get('/stats', [\App\Http\Controllers\Api\Admin\Dashboard\UsageAnalysisController::class, 'getStats']);
      // Charts
      Route::get('/period-chart', [\App\Http\Controllers\Api\Admin\Dashboard\UsageAnalysisController::class, 'getUsagePeriod']);
      Route::get('/peak-hours', [\App\Http\Controllers\Api\Admin\Dashboard\UsageAnalysisController::class, 'getPeakHours']);
      Route::get('/peak-locations', [\App\Http\Controllers\Api\Admin\Dashboard\UsageAnalysisController::class, 'getPeakUsageByLocation']);
      // Table
      Route::get('/details', [\App\Http\Controllers\Api\Admin\Dashboard\UsageAnalysisController::class, 'getChargerDetails']);
      Route::get('/locations', [\App\Http\Controllers\Api\Admin\Dashboard\UsageAnalysisController::class, 'getLocations']);
      Route::get('/years', [\App\Http\Controllers\Api\Admin\Dashboard\UsageAnalysisController::class, 'getAvailableYears']);
  });
  
  // -----------------------------------------------------------------
  // Dashboard Analytics Route
  // -----------------------------------------------------------------
  // This route provides data for the Analytical Dashboard (Revenue, Energy, Sessions).
  Route::get('/dashboard/analytics', [AnalyticalController::class, 'index'])
    ->name('dashboard.analytics')
    ->middleware('can:is-root-or-super-admin');

  // Comparative analytics endpoint
  Route::get('/dashboard/comparative-analytics', [AnalyticalController::class, 'comparativeAnalytics'])
    ->name('dashboard.comparative-analytics')
    ->middleware('can:is-root-or-super-admin');

  // -----------------------------------------------------------------
  // User Management
  // -----------------------------------------------------------------
  Route::prefix('users')->group(function () {

    // Admin Management
    // admins (index, store, show, update, destroy)
    Route::apiResource('admins', \App\Http\Controllers\Api\Admin\User\AdminController::class)->middleware('can:is-root-or-super-admin');

    // Bulk Delete Admins
    Route::delete('admins', [\App\Http\Controllers\Api\Admin\User\AdminController::class, 'bulkDestroy'])->middleware('can:is-root-or-super-admin');

    // Force Reset Password (sends email to the admin)
    Route::post('admins/{admin}/force-reset-password', [\App\Http\Controllers\Api\Admin\User\AdminController::class, 'forceResetPassword'])
      ->name('admins.force-reset-password')
      ->middleware('can:is-root-or-super-admin');

    // Member Management
    // READ-ONLY Routes (Accessible by WL Admin, Super Admin, Root)
    // Only allow listing and viewing details
    Route::apiResource('members', \App\Http\Controllers\Api\Admin\User\MemberController::class)
      ->only(['index', 'show']);

    // WRITE/MODIFICATION Routes (Restricted to Root & Super Admin)
    Route::middleware('can:is-root-or-super-admin')->group(function () {

      // Standard Write Operations (Create, Update, Delete)
      Route::apiResource('members', \App\Http\Controllers\Api\Admin\User\MemberController::class)
        ->only(['store', 'update', 'destroy']);

      // Bulk Delete
      Route::delete('members', [\App\Http\Controllers\Api\Admin\User\MemberController::class, 'bulkDestroy']);

      // Force Reset Password
      Route::post('members/{member}/force-reset-password', [\App\Http\Controllers\Api\Admin\User\MemberController::class, 'forceResetPassword']);

      // Unban Member
      Route::post('members/{member}/unban', [\App\Http\Controllers\Api\Admin\User\MemberController::class, 'unban']);
    });
  });

  // =================================================================
  // Promotion Management Routes
  // =================================================================
  Route::prefix('promotions')->middleware('can:is-root-or-super-admin')->group(function () {

    Route::get('all-vouchers', [\App\Http\Controllers\Api\Admin\Promotion\VoucherController::class, 'all']);

    // Helper: Generate random voucher code
    Route::post('vouchers/generate-code', [\App\Http\Controllers\Api\Admin\Promotion\VoucherController::class, 'generateCode']);

    // Bulk Delete
    Route::delete('vouchers', [\App\Http\Controllers\Api\Admin\Promotion\VoucherController::class, 'bulkDestroy']);

    // Standard CRUD
    Route::apiResource('vouchers', \App\Http\Controllers\Api\Admin\Promotion\VoucherController::class);

    // Template Management
    Route::delete('voucher-templates', [\App\Http\Controllers\Api\Admin\Promotion\TemplateController::class, 'bulkDestroy']);
    Route::apiResource('voucher-templates', \App\Http\Controllers\Api\Admin\Promotion\TemplateController::class);

    // Program Management
    Route::delete('programs', [\App\Http\Controllers\Api\Admin\Promotion\ProgramController::class, 'bulkDestroy']);
    Route::apiResource('programs', \App\Http\Controllers\Api\Admin\Promotion\ProgramController::class);

    // Voucher Claims History
    Route::get('voucher-claims/stats', [\App\Http\Controllers\Api\Admin\Promotion\VoucherClaimController::class, 'stats']);
    Route::get('voucher-claims', [\App\Http\Controllers\Api\Admin\Promotion\VoucherClaimController::class, 'index']);
    Route::get('voucher-claims/{voucherClaim}', [\App\Http\Controllers\Api\Admin\Promotion\VoucherClaimController::class, 'show']);

    // Program Trackers
    Route::post('program-trackers/{id}/retry', [\App\Http\Controllers\Api\Admin\Promotion\ProgramTrackerController::class, 'retry']);
    Route::get('program-trackers/stats', [\App\Http\Controllers\Api\Admin\Promotion\ProgramTrackerController::class, 'stats']);
    Route::get('program-trackers', [\App\Http\Controllers\Api\Admin\Promotion\ProgramTrackerController::class, 'index']);
    Route::get('program-trackers/{userProgressTracker}', [\App\Http\Controllers\Api\Admin\Promotion\ProgramTrackerController::class, 'show']);
  });

  // -----------------------------------------------------------------
  // Notification Management Routes
  // -----------------------------------------------------------------
  // All routes related to notification management for Super Admins.

  Route::prefix('notifications')->middleware('can:is-root-or-super-admin')->group(function () {

    // GET /api/admin/notifications - List all notifications with filters
    Route::get('/', [\App\Http\Controllers\Api\Admin\NotificationController::class, 'index']);

    // POST /api/admin/notifications - Create a new notification
    Route::post('/', [\App\Http\Controllers\Api\Admin\NotificationController::class, 'store']);

    // GET /api/admin/notifications/templates - Get all automated templates
    Route::get('/templates', [\App\Http\Controllers\Api\Admin\NotificationController::class, 'templates']);

    // PUT /api/admin/notifications/templates/{id} - Update an automated template
    Route::put('/templates/{id}', [\App\Http\Controllers\Api\Admin\NotificationController::class, 'updateTemplate']);

    // GET /api/admin/notifications/{id}/progress - Get notification sending progress
    Route::get('/{id}/progress', [\App\Http\Controllers\Api\Admin\NotificationController::class, 'progress']);

    // GET /api/admin/notifications/{id} - Show single notification details
    Route::get('/{id}', [\App\Http\Controllers\Api\Admin\NotificationController::class, 'show']);

    // PUT /api/admin/notifications/{id} - Update an existing notification
    Route::put('/{id}', [\App\Http\Controllers\Api\Admin\NotificationController::class, 'update']);

    // DELETE /api/admin/notifications/{id} - Delete a notification
    Route::delete('/{id}', [\App\Http\Controllers\Api\Admin\NotificationController::class, 'destroy']);

    // POST /api/admin/notifications/{id}/send - Send notification immediately
    Route::post('/{id}/send', [\App\Http\Controllers\Api\Admin\NotificationController::class, 'send']);
  });

  // =================================================================================
  // Reservation Management Routes
  // =================================================================================
  // Routes for managing reservations
  // White labelling admins can only manage their own stations' reservations
  // Super admins and root can manage all reservations

  Route::prefix('reservations')->name('reservations.')->group(function () {

    // Get reservation overview/statistics
    Route::get('/overview', [\App\Http\Controllers\Api\Admin\ReservationController::class, 'overview'])
      ->name('overview');

    // Get accessible stations for filters
    Route::get('/stations', [\App\Http\Controllers\Api\Admin\ReservationController::class, 'getStations'])
      ->name('stations');

    // List all reservations with filters
    Route::get('/', [\App\Http\Controllers\Api\Admin\ReservationController::class, 'index'])
      ->name('index');

    // Get single reservation details
    Route::get('/{id}', [\App\Http\Controllers\Api\Admin\ReservationController::class, 'show'])
      ->name('show');

    // Update reservation
    Route::put('/{id}', [\App\Http\Controllers\Api\Admin\ReservationController::class, 'update'])
      ->name('update');

    // Cancel reservation
    Route::post('/{id}/cancel', [\App\Http\Controllers\Api\Admin\ReservationController::class, 'cancel'])
      ->name('cancel');

    // Delete reservation
    Route::delete('/{id}', [\App\Http\Controllers\Api\Admin\ReservationController::class, 'destroy'])
      ->name('destroy');
  });

  // =================================================================================
  // Chat Management Routes
  // =================================================================================
  // Routes for managing customer service chat
  // Super admins can manage all chats



  Route::prefix('chat')->middleware('can:is-root-or-super-admin')->name('chat.')->group(function () {
    
    // Get chat statistics
    Route::get('/statistics', [\App\Http\Controllers\Api\Admin\ChatController::class, 'statistics'])
      ->name('statistics');
    
    // Get unread count
    Route::get('/unread-count', [\App\Http\Controllers\Api\Admin\ChatController::class, 'unreadCount'])
      ->name('unread-count');
    
    // List all active chat sessions
    Route::get('/', [\App\Http\Controllers\Api\Admin\ChatController::class, 'index'])
      ->name('index');
    
    // Get archived chat sessions (resolved)
    Route::get('/archived', [\App\Http\Controllers\Api\Admin\ChatController::class, 'archived'])
      ->name('archived');
    
    // Get closed/archived chat sessions
    Route::get('/closed', [\App\Http\Controllers\Api\Admin\ChatController::class, 'closed'])
      ->name('closed');
    
    // Get single chat session
    Route::get('/{id}', [\App\Http\Controllers\Api\Admin\ChatController::class, 'show'])
      ->name('show');
    
    // Get messages for a chat session
    Route::get('/{id}/messages', [\App\Http\Controllers\Api\Admin\ChatController::class, 'messages'])
      ->name('messages');
    
    // Update chat status
    Route::put('/{id}/status', [\App\Http\Controllers\Api\Admin\ChatController::class, 'updateStatus'])
      ->name('update-status');
    
    // Assign admin to chat
    Route::put('/{id}/assign', [\App\Http\Controllers\Api\Admin\ChatController::class, 'assignAdmin'])
      ->name('assign-admin');
    
    // Export chat transcript as PDF
    Route::get('/{id}/export/pdf', [\App\Http\Controllers\Api\Admin\ChatController::class, 'exportPdf'])
      ->name('export-pdf');
    
    // Export chat transcript as CSV
    Route::get('/{id}/export/csv', [\App\Http\Controllers\Api\Admin\ChatController::class, 'exportCsv'])
      ->name('export-csv');
  });

  // =================================================================================
  // Vehicle Management Routes
  // =================================================================================

  Route::prefix('vehicle-brands')->middleware('can:is-root-or-super-admin')->name('vehicle-brands.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\Admin\Vehicle\VehicleBrandController::class, 'index'])
      ->name('index');
    Route::post('/', [\App\Http\Controllers\Api\Admin\Vehicle\VehicleBrandController::class, 'store'])
      ->name('store');
    Route::get('/{vehicleBrand}', [\App\Http\Controllers\Api\Admin\Vehicle\VehicleBrandController::class, 'show'])
      ->name('show');
    Route::match(['put', 'post'], '/{vehicleBrand}', [\App\Http\Controllers\Api\Admin\Vehicle\VehicleBrandController::class, 'update'])
      ->name('update');
    Route::delete('/{vehicleBrand}', [\App\Http\Controllers\Api\Admin\Vehicle\VehicleBrandController::class, 'destroy'])
      ->name('destroy');
    Route::delete('/', [\App\Http\Controllers\Api\Admin\Vehicle\VehicleBrandController::class, 'bulkDestroy'])
      ->name('bulk-destroy');
  });

  Route::prefix('vehicle-models')->middleware('can:is-root-or-super-admin')->name('vehicle-models.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\Admin\Vehicle\VehicleModelController::class, 'index'])
      ->name('index');
    Route::post('/', [\App\Http\Controllers\Api\Admin\Vehicle\VehicleModelController::class, 'store'])
      ->name('store');
    Route::get('/{vehicleModel}', [\App\Http\Controllers\Api\Admin\Vehicle\VehicleModelController::class, 'show'])
      ->name('show');
    Route::match(['put', 'post'], '/{vehicleModel}', [\App\Http\Controllers\Api\Admin\Vehicle\VehicleModelController::class, 'update'])
      ->name('update'); // Changed to match PUT/POST for FormData compatibility
    Route::delete('/{vehicleModel}', [\App\Http\Controllers\Api\Admin\Vehicle\VehicleModelController::class, 'destroy'])
      ->name('destroy');
    Route::delete('/', [\App\Http\Controllers\Api\Admin\Vehicle\VehicleModelController::class, 'bulkDestroy'])
      ->name('bulk-destroy');
  });

  Route::prefix('vehicles')->middleware('can:is-root-or-super-admin')->name('vehicles.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\Admin\Vehicle\VehicleController::class, 'index'])
      ->name('index');
    Route::get('/{vehicle}', [\App\Http\Controllers\Api\Admin\Vehicle\VehicleController::class, 'show'])
      ->name('show');
  });

  // =================================================================================
  // OCPP Command Management Routes
  // =================================================================================
  // Routes for sending OCPP commands to charge points
  // Requirements: 16.1, 16.2, 16.3, 16.7

  Route::prefix('ocpp')->middleware('can:is-root-or-super-admin')->name('ocpp.')->group(function () {
    
    // POST /api/admin/ocpp/remote-start - Send remote start command
    Route::post('/remote-start', [\App\Http\Controllers\Api\Admin\OcppCommandController::class, 'remoteStart'])
      ->name('remote-start');
    
    // POST /api/admin/ocpp/remote-stop - Send remote stop command
    Route::post('/remote-stop', [\App\Http\Controllers\Api\Admin\OcppCommandController::class, 'remoteStop'])
      ->name('remote-stop');
    
    // POST /api/admin/ocpp/reset - Send reset command
    Route::post('/reset', [\App\Http\Controllers\Api\Admin\OcppCommandController::class, 'reset'])
      ->name('reset');
    
    // GET /api/admin/ocpp/chargers/{id}/connection-status - Get connection status
    Route::get('/chargers/{id}/connection-status', [\App\Http\Controllers\Api\Admin\OcppCommandController::class, 'connectionStatus'])
      ->name('chargers.connection-status');
  });

  // =================================================================================
  // Station & Charger Management Routes
  // =================================================================================
  // Routes for managing charging stations and chargers
  // Root and Super Admin can manage all stations
  // White Label Admin can only manage their own stations (enforced by StationPolicy)
  // Requirements: 14.1, 14.2, 14.3

  Route::prefix('stations')->name('stations.')->group(function () {
    
    // GET /api/admin/stations - List all stations with filters
    // WL Admin: sees only their stations, Super Admin/Root: sees all
    Route::get('/', [\App\Http\Controllers\Api\Admin\StationController::class, 'index'])
      ->name('index');
    
    // POST /api/admin/stations - Create new station
    // WL Admin: creates station with their admin_id, Super Admin/Root: can specify any admin_id
    Route::post('/', [\App\Http\Controllers\Api\Admin\StationController::class, 'store'])
      ->name('store');
    
    // GET /api/admin/stations/{id} - Get single station details
    // WL Admin: can only view their own stations, Super Admin/Root: can view any
    Route::get('/{id}', [\App\Http\Controllers\Api\Admin\StationController::class, 'show'])
      ->name('show');
    
    // PUT /api/admin/stations/{id} - Update station
    // WL Admin: can only update their own stations, Super Admin/Root: can update any
    Route::put('/{id}', [\App\Http\Controllers\Api\Admin\StationController::class, 'update'])
      ->name('update');
    
    // POST /api/admin/stations/{id} - Update station (for FormData compatibility)
    Route::post('/{id}', [\App\Http\Controllers\Api\Admin\StationController::class, 'update'])
      ->name('update-post');
    
    // DELETE /api/admin/stations/{id} - Delete station
    // WL Admin: can only delete their own stations, Super Admin/Root: can delete any
    Route::delete('/{id}', [\App\Http\Controllers\Api\Admin\StationController::class, 'destroy'])
      ->name('destroy');
  });

  // Charger Management Routes
  Route::prefix('chargers')->middleware('can:is-root-or-super-admin')->name('chargers.')->group(function () {
    
    // GET /api/admin/chargers - List chargers (with optional filters)
    // Query params: ?unattached=true (for unattached chargers), ?station_id=X (for specific station)
    Route::get('/', [\App\Http\Controllers\Api\Admin\ChargerController::class, 'index'])
      ->name('index');
    
    // POST /api/admin/chargers - Create new charger
    Route::post('/', [\App\Http\Controllers\Api\Admin\ChargerController::class, 'store'])
      ->name('store');
    
    // PUT /api/admin/chargers/{id} - Update charger
    Route::put('/{id}', [\App\Http\Controllers\Api\Admin\ChargerController::class, 'update'])
      ->name('update');
    
    // DELETE /api/admin/chargers/{id} - Delete charger
    Route::delete('/{id}', [\App\Http\Controllers\Api\Admin\ChargerController::class, 'destroy'])
      ->name('destroy');
  });

  // =================================================================================
  // Maintenance Management Routes
  // =================================================================================
  // Routes for managing charger maintenance records
  // Root and Super Admin can manage all maintenance records
  // Requirements: 14.1, 14.2, 14.3

  Route::prefix('maintenance')->middleware('can:is-root-or-super-admin')->name('maintenance.')->group(function () {
    
    // GET /api/admin/maintenance - List all maintenance records with filters
    Route::get('/', [\App\Http\Controllers\Api\Admin\MaintenanceController::class, 'index'])
      ->name('index');
    
    // GET /api/admin/maintenance/calendar - Get maintenance calendar view
    Route::get('/calendar', [\App\Http\Controllers\Api\Admin\MaintenanceController::class, 'calendar'])
      ->name('calendar');
    
    // POST /api/admin/maintenance - Create new maintenance record
    Route::post('/', [\App\Http\Controllers\Api\Admin\MaintenanceController::class, 'store'])
      ->name('store');
    
    // GET /api/admin/maintenance/{id} - Get single maintenance record details
    Route::get('/{id}', [\App\Http\Controllers\Api\Admin\MaintenanceController::class, 'show'])
      ->name('show');
    
    // PUT /api/admin/maintenance/{id} - Update maintenance record
    Route::put('/{id}', [\App\Http\Controllers\Api\Admin\MaintenanceController::class, 'update'])
      ->name('update');
    
    // POST /api/admin/maintenance/{id} - Update maintenance record (for FormData compatibility)
    Route::post('/{id}', [\App\Http\Controllers\Api\Admin\MaintenanceController::class, 'update'])
      ->name('update-post');
    
    // DELETE /api/admin/maintenance/{id} - Delete maintenance record
    Route::delete('/{id}', [\App\Http\Controllers\Api\Admin\MaintenanceController::class, 'destroy'])
      ->name('destroy');
  });

  // =================================================================================
  // Audit Log Management Routes
  // =================================================================================
  // Routes for querying audit logs
  // Only accessible by root and super_admin roles
  // Requirements: 4.1, 4.6

  Route::prefix('audit-logs')->middleware('can:is-root-or-super-admin')->name('audit-logs.')->group(function () {
    
    // GET /api/admin/audit-logs - List all audit logs with filters
    Route::get('/', [\App\Http\Controllers\Api\Admin\AdminAuditLogController::class, 'index'])
      ->name('index');
    
    // GET /api/admin/audit-logs/{id} - Get single audit log details
    Route::get('/{id}', [\App\Http\Controllers\Api\Admin\AdminAuditLogController::class, 'show'])
      ->name('show');
  });

  // Continue Other Module Route
  // ...

});
