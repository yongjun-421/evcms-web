<?php
// in app/Http/Controllers/Api/Admin/User/AdminController.php

namespace App\Http\Controllers\Api\Admin\User;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\Admin\AdminManagementService;
use App\Http\Resources\Admin\AdminResource;
use App\Http\Requests\Admin\User\UpdateAdminRequest;
use App\Http\Requests\Admin\User\StoreAdminRequest;
use App\Http\Requests\Admin\User\UpdateAdminRequet;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    // Dependency Injection: Inject the service that handles the business logic.
    public function __construct(protected AdminManagementService $adminService) {}

    /**
     * Display a listing of the admins.
     * GET /api/admin/admins
     */
    public function index(Request $request)
    {
        // Call the service to get the paginated and filtered list.
        $admins = $this->adminService->listAdmins($request);

        // Return the data using the resource we created earlier (reusing AdminResource).
        return AdminResource::collection($admins);
    }

    /**
     * Remove the specified admin from storage.
     * DELETE /api/admin/admins/{admin}
     */
    public function destroy(Admin $admin)
    {
        // Ensure we are not deleting a root user or self (logic handled in service).
        $this->adminService->deleteAdmin($admin);

        return response()->noContent();
    }

    /**
     * Bulk delete admins.
     * DELETE /api/admin/admins
     */
    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:admins,id'
        ]);

        $this->adminService->bulkDeleteAdmins($request->input('ids'));

        return response()->noContent();
    }

    /**
     * Force reset password for a specific admin.
     * POST /api/admin/admins/{admin}/force-reset-password
     */
    public function forceResetPassword(Admin $admin)
    {
        // Call the service to handle token generation and email sending.
        $this->adminService->forcePasswordReset($admin);

        return response()->json([
            'message' => 'Password reset link has been sent to the admin.'
        ]);
    }

    /**
     * Store a newly created admin.
     * POST /api/admin/users/admins
     */
    public function store(StoreAdminRequest $request)
    {
        $validated = $request->validated();
        $avatar = $request->file('avatar'); // Get the file if it exists

        $admin = $this->adminService->createAdmin($validated, $avatar);

        return (new AdminResource($admin))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified admin.
     * GET /api/admin/users/admins/{admin}
     */
    public function show(Admin $admin)
    {
        return new AdminResource($admin);
    }

    /**
     * Update the specified admin.
     * PUT/PATCH /api/admin/users/admins/{admin} (Note: Use POST with _method=PUT for FormData with files)
     */
    public function update(UpdateAdminRequest $request, Admin $admin)
    {
        if ($admin->id === Auth::id()) {
            return response()->json(['message' => 'Please go to the Profile page to edit your own details.'], 403);
        }

        $validated = $request->validated();
        $avatar = $request->file('avatar');

        $updatedAdmin = $this->adminService->updateAdmin($admin, $validated, $avatar);

        return new AdminResource($updatedAdmin);
    }
}
