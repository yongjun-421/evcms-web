<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\AdminAuditLog;
use App\Models\Station;
use App\Models\Charger;
use App\Models\Member;
use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AdminAuditLogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get existing admins for context
        $rootAdmin = Admin::where('role', 'root')->first();
        $superAdmin = Admin::where('role', 'super_admin')->first();
        $wlAdmin = Admin::where('role', 'wl_admin')->first();
        
        // Get some existing entities for realistic references
        $station = Station::first();
        $charger = Charger::first();
        $member = Member::first();
        $notification = Notification::first();
        
        // Base timestamp - 30 days ago
        $baseTime = Carbon::now()->subDays(30);
        
        // 1. Station Creation - with admin context
        AdminAuditLog::create([
            'admin_id' => $rootAdmin?->id,
            'action' => AdminAuditLog::ACTION_CREATED,
            'entity_type' => 'App\\Models\\Station',
            'entity_id' => $station?->id ?? 1,
            'old_data' => null,
            'new_data' => [
                'name' => 'Downtown Charging Hub',
                'operator' => 'EV Power Co.',
                'address' => '123 Main Street, City Center',
                'latitude' => 40.7128,
                'longitude' => -74.0060,
                'operating_hours' => '24 Hours',
            ],
            'ip_address' => '192.168.1.100',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            'http_method' => 'POST',
            'endpoint_path' => '/api/admin/stations',
            'status_code' => 201,
            'created_at' => $baseTime->copy()->addHours(1),
        ]);
        
        // 2. Station Update - with admin context
        AdminAuditLog::create([
            'admin_id' => $superAdmin?->id,
            'action' => AdminAuditLog::ACTION_UPDATED,
            'entity_type' => 'App\\Models\\Station',
            'entity_id' => $station?->id ?? 1,
            'old_data' => [
                'name' => 'Downtown Charging Hub',
                'operating_hours' => '24 Hours',
            ],
            'new_data' => [
                'name' => 'Downtown Charging Hub - Premium',
                'operating_hours' => '06:00 AM - 11:00 PM',
            ],
            'ip_address' => '192.168.1.101',
            'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
            'http_method' => 'PUT',
            'endpoint_path' => '/api/admin/stations/' . ($station?->id ?? 1),
            'status_code' => 200,
            'created_at' => $baseTime->copy()->addHours(5),
        ]);
        
        // 3. Charger Creation - with admin context
        AdminAuditLog::create([
            'admin_id' => $wlAdmin?->id,
            'action' => AdminAuditLog::ACTION_CREATED,
            'entity_type' => 'App\\Models\\Charger',
            'entity_id' => $charger?->id ?? 1,
            'old_data' => null,
            'new_data' => [
                'station_id' => $station?->id ?? 1,
                'connector_type' => 'CCS',
                'power_output' => 150.00,
                'status' => 'available',
                'operational_status' => 'operational',
                'fee' => 0.35,
            ],
            'ip_address' => '10.0.0.50',
            'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36',
            'http_method' => 'POST',
            'endpoint_path' => '/api/admin/chargers',
            'status_code' => 201,
            'created_at' => $baseTime->copy()->addHours(8),
        ]);
        
        // 4. Charger Update - with admin context
        AdminAuditLog::create([
            'admin_id' => $superAdmin?->id,
            'action' => AdminAuditLog::ACTION_UPDATED,
            'entity_type' => 'App\\Models\\Charger',
            'entity_id' => $charger?->id ?? 1,
            'old_data' => [
                'status' => 'available',
                'operational_status' => 'operational',
                'fee' => 0.35,
            ],
            'new_data' => [
                'status' => 'maintenance',
                'operational_status' => 'under_maintenance',
                'fee' => 0.35,
            ],
            'ip_address' => '192.168.1.101',
            'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
            'http_method' => 'PATCH',
            'endpoint_path' => '/api/admin/chargers/' . ($charger?->id ?? 1),
            'status_code' => 200,
            'created_at' => $baseTime->copy()->addDays(2),
        ]);
        
        // 5. Member Update - with admin context and sensitive data masking
        AdminAuditLog::create([
            'admin_id' => $rootAdmin?->id,
            'action' => AdminAuditLog::ACTION_UPDATED,
            'entity_type' => 'App\\Models\\Member',
            'entity_id' => $member?->id ?? 1,
            'old_data' => [
                'full_name' => 'John Doe',
                'email' => 'john.doe@example.com',
                'status' => 'active',
                'password' => '********', // Masked
            ],
            'new_data' => [
                'full_name' => 'John Doe',
                'email' => 'john.doe@example.com',
                'status' => 'suspended',
                'password' => '********', // Masked
            ],
            'ip_address' => '192.168.1.100',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            'http_method' => 'PUT',
            'endpoint_path' => '/api/admin/members/' . ($member?->id ?? 1),
            'status_code' => 200,
            'created_at' => $baseTime->copy()->addDays(3),
        ]);
        
        // 6. Notification Creation - with admin context
        AdminAuditLog::create([
            'admin_id' => $superAdmin?->id,
            'action' => AdminAuditLog::ACTION_CREATED,
            'entity_type' => 'App\\Models\\Notification',
            'entity_id' => $notification?->id ?? 1,
            'old_data' => null,
            'new_data' => [
                'title' => 'System Maintenance Notice',
                'message' => 'Scheduled maintenance on Sunday',
                'type' => 'system',
                'status' => 'draft',
            ],
            'ip_address' => '192.168.1.101',
            'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
            'http_method' => 'POST',
            'endpoint_path' => '/api/admin/notifications',
            'status_code' => 201,
            'created_at' => $baseTime->copy()->addDays(5),
        ]);
        
        // 7. Station Deletion - with admin context
        AdminAuditLog::create([
            'admin_id' => $rootAdmin?->id,
            'action' => AdminAuditLog::ACTION_DELETED,
            'entity_type' => 'App\\Models\\Station',
            'entity_id' => 999, // Non-existent ID for deleted record
            'old_data' => [
                'name' => 'Old Station',
                'operator' => 'Legacy Operator',
                'address' => '456 Old Street',
                'latitude' => 40.7580,
                'longitude' => -73.9855,
            ],
            'new_data' => null,
            'ip_address' => '192.168.1.100',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            'http_method' => 'DELETE',
            'endpoint_path' => '/api/admin/stations/999',
            'status_code' => 200,
            'created_at' => $baseTime->copy()->addDays(7),
        ]);
        
        // 8. HTTP Request Log - GET request with admin context
        AdminAuditLog::create([
            'admin_id' => $wlAdmin?->id,
            'action' => AdminAuditLog::ACTION_HTTP_REQUEST,
            'entity_type' => null,
            'entity_id' => null,
            'old_data' => null,
            'new_data' => null,
            'ip_address' => '10.0.0.50',
            'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36',
            'http_method' => 'GET',
            'endpoint_path' => '/api/admin/stations',
            'status_code' => 200,
            'created_at' => $baseTime->copy()->addDays(10),
        ]);
        
        // 9. Failed Authentication - 401 status, no admin context
        AdminAuditLog::create([
            'admin_id' => null,
            'action' => AdminAuditLog::ACTION_HTTP_REQUEST,
            'entity_type' => null,
            'entity_id' => null,
            'old_data' => null,
            'new_data' => null,
            'ip_address' => '203.0.113.45',
            'user_agent' => 'PostmanRuntime/7.29.2',
            'http_method' => 'POST',
            'endpoint_path' => '/api/admin/login',
            'status_code' => 401,
            'created_at' => $baseTime->copy()->addDays(12),
        ]);
        
        // 10. Authorization Failure - 403 status, with admin context
        AdminAuditLog::create([
            'admin_id' => $wlAdmin?->id,
            'action' => AdminAuditLog::ACTION_HTTP_REQUEST,
            'entity_type' => null,
            'entity_id' => null,
            'old_data' => null,
            'new_data' => null,
            'ip_address' => '10.0.0.50',
            'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36',
            'http_method' => 'DELETE',
            'endpoint_path' => '/api/admin/admins/1',
            'status_code' => 403,
            'created_at' => $baseTime->copy()->addDays(14),
        ]);
        
        // 11. System Action - No admin context (background job)
        AdminAuditLog::create([
            'admin_id' => null,
            'action' => AdminAuditLog::ACTION_UPDATED,
            'entity_type' => 'App\\Models\\Charger',
            'entity_id' => $charger?->id ?? 1,
            'old_data' => [
                'status' => 'maintenance',
                'operational_status' => 'under_maintenance',
            ],
            'new_data' => [
                'status' => 'available',
                'operational_status' => 'operational',
            ],
            'ip_address' => null,
            'user_agent' => null,
            'http_method' => null,
            'endpoint_path' => null,
            'status_code' => null,
            'created_at' => $baseTime->copy()->addDays(16),
        ]);
        
        // 12. Multiple entity types - MembershipTier creation
        AdminAuditLog::create([
            'admin_id' => $rootAdmin?->id,
            'action' => AdminAuditLog::ACTION_CREATED,
            'entity_type' => 'App\\Models\\MembershipTier',
            'entity_id' => 1,
            'old_data' => null,
            'new_data' => [
                'name' => 'Platinum',
                'start_point' => 5000,
                'end_point' => null,
                'description' => 'Premium tier with exclusive benefits',
            ],
            'ip_address' => '192.168.1.100',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            'http_method' => 'POST',
            'endpoint_path' => '/api/admin/membership-tiers',
            'status_code' => 201,
            'created_at' => $baseTime->copy()->addDays(18),
        ]);
        
        // 13. Voucher creation
        AdminAuditLog::create([
            'admin_id' => $superAdmin?->id,
            'action' => AdminAuditLog::ACTION_CREATED,
            'entity_type' => 'App\\Models\\Voucher',
            'entity_id' => 1,
            'old_data' => null,
            'new_data' => [
                'code' => 'SUMMER2025',
                'discount_type' => 'percentage',
                'discount_value' => 20.00,
                'valid_from' => '2025-06-01',
                'valid_until' => '2025-08-31',
            ],
            'ip_address' => '192.168.1.101',
            'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
            'http_method' => 'POST',
            'endpoint_path' => '/api/admin/vouchers',
            'status_code' => 201,
            'created_at' => $baseTime->copy()->addDays(20),
        ]);
        
        // 14. Recent activity - Station update from today
        AdminAuditLog::create([
            'admin_id' => $superAdmin?->id,
            'action' => AdminAuditLog::ACTION_UPDATED,
            'entity_type' => 'App\\Models\\Station',
            'entity_id' => $station?->id ?? 1,
            'old_data' => [
                'operating_hours' => '06:00 AM - 11:00 PM',
            ],
            'new_data' => [
                'operating_hours' => '24 Hours',
            ],
            'ip_address' => '192.168.1.101',
            'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
            'http_method' => 'PATCH',
            'endpoint_path' => '/api/admin/stations/' . ($station?->id ?? 1),
            'status_code' => 200,
            'created_at' => Carbon::now()->subHours(2),
        ]);
        
        // 15. Recent activity - Member creation from today
        AdminAuditLog::create([
            'admin_id' => $wlAdmin?->id,
            'action' => AdminAuditLog::ACTION_CREATED,
            'entity_type' => 'App\\Models\\Member',
            'entity_id' => 100,
            'old_data' => null,
            'new_data' => [
                'full_name' => 'Jane Smith',
                'email' => 'jane.smith@example.com',
                'phone_no' => '+1234567890',
                'status' => 'active',
                'password' => '********', // Masked
            ],
            'ip_address' => '10.0.0.50',
            'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36',
            'http_method' => 'POST',
            'endpoint_path' => '/api/admin/members',
            'status_code' => 201,
            'created_at' => Carbon::now()->subMinutes(30),
        ]);
    }
}
