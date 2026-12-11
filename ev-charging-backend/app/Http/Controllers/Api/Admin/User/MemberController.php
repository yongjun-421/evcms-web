<?php

namespace App\Http\Controllers\Api\Admin\User;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Services\Admin\MemberManagementService;
use App\Http\Resources\Admin\MemberResource;
use App\Http\Requests\Admin\User\StoreMemberRequest;
use App\Http\Requests\Admin\User\UpdateMemberRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Validation\ValidationException;

class MemberController extends Controller
{
    /**
     * Inject the service via the constructor.
     */
    public function __construct(protected MemberManagementService $memberService) {}

    /**
     * Display a listing of the members.
     * GET /api/admin/users/members
     */
    public function index(Request $request)
    {
        $members = $this->memberService->listMembers($request);
        return MemberResource::collection($members);
    }

    /**
     * Store a newly created member in storage.
     * POST /api/admin/users/members
     */
    public function store(StoreMemberRequest $request)
    {
        $validated = $request->validated();
        $member = $this->memberService->createMember($validated);

        return (new MemberResource($member))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified member.
     * GET /api/admin/users/members/{member}
     */
    public function show(Member $member)
    {
        // Eager load relationships for the single view to ensure data availability.
        $member->load(['points', 'currentTier', 'latestPlanRecord', 'referrer']);

        return new MemberResource($member);
    }

    /**
     * Update the specified member in storage.
     * PUT /api/admin/users/members/{member}
     */
    public function update(UpdateMemberRequest $request, Member $member)
    {
        $validated = $request->validated();
        $updatedMember = $this->memberService->updateMember($member, $validated);

        return new MemberResource($updatedMember);
    }

    /**
     * Remove the specified member from storage.
     * DELETE /api/admin/users/members/{member}
     */
    public function destroy(Member $member)
    {
        $this->memberService->deleteMember($member);
        return response()->noContent();
    }

    /**
     * Bulk delete members.
     * DELETE /api/admin/users/members
     */
    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:members,id'
        ]);

        $this->memberService->bulkDeleteMembers($request->input('ids'));
        return response()->noContent();
    }

    /**
     * Unban a member manually.
     * POST /api/admin/users/members/{member}/unban
     */
    public function unban(Member $member)
    {
        $this->memberService->unbanMember($member);

        return response()->json(['message' => 'Member has been unbanned successfully.']);
    }

    /**
     * Handle the password setup/reset for a Member.
     * This is a public endpoint.
     */
    public function setupPassword(Request $request)
    {
        // Validate input
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|confirmed|min:8',
        ]);

        // Attempt to reset the password using the 'members' broker.
        $status = Password::broker('members')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($member, $password) {
                $member->forceFill([
                    'password' => Hash::make($password)
                ])->save();

                if ($member->status === 'inactive') {
                    $member->update(['status' => 'active']);
                }
            }
        );

        if ($status == Password::PASSWORD_RESET) {
            return response()->json(['message' => 'Password set successfully. You can now login to the App.']);
        }

        throw ValidationException::withMessages(['email' => [__($status)]]);
    }


    /**
     * Manually send the password setup/reset email.
     * POST /api/admin/users/members/{member}/force-reset-password
     */
    public function forceResetPassword(Member $member)
    {
        $this->memberService->sendPasswordReset($member);
        return response()->json([
            'message' => 'Password reset link has been sent to the member.'
        ]);
    }
}
