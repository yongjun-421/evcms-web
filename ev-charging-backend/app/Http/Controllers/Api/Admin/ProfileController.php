<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ProfileService;
use Illuminate\Http\Request;
use App\Http\Resources\Admin\AdminResource;
use App\Models\Admin;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\Admin\Profile\UpdateDetailsRequest;
use App\Http\Requests\Admin\Profile\UpdateAvatarRequest;
use App\Http\Requests\Admin\Profile\ChangePasswordRequest;
use App\Http\Requests\Admin\Profile\RequestEmailChangeRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Config;
use Illuminate\Http\RedirectResponse; 


class ProfileController extends Controller
{
    public function __construct(protected ProfileService $profileService) {}

    public function show(Request $request): AdminResource
    {
        return new AdminResource(Auth::user());
    }

    public function updateDetails(UpdateDetailsRequest $request): AdminResource
    {
    
        // Auth::user() gets the current admin model.
        // `$request->validated()` gets all the validated request data.
        $updatedAdmin = $this->profileService->updateDetails(Auth::user(), $request->validated());
        return new AdminResource($updatedAdmin);
    }

    public function updateAvatar(UpdateAvatarRequest $request): AdminResource
    {

        // `validated()` ensures that a file named `avatar` that passed all validation rules exists in the request.
        // `file('avatar')` retrieves the uploaded file object from the request.
        $updatedAdmin = $this->profileService->updateAvatar(Auth::user(), $request->file('avatar'));

        // Return the updated user information, which now includes the new `avatar_url`.
        return new AdminResource($updatedAdmin);
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $this->profileService->changePassword(Auth::user(), $request->validated('password'));
        
        // Return a 204 No Content indicate Success
        return response()->json(['message' => 'Successfully change password']);
    }

    public function requestEmailChange(RequestEmailChangeRequest $request): JsonResponse
    {
        $this->profileService->RequestEmailChange(Auth::user(), $request->validated('new_email'));

        return response()->json(['message' => 'Successfully send change email request']);
    }

    public function verifyNewEmail(string $token)
    {
        // Delegate the token to the Service to handle all complex validation and update logic.
        $success = $this->profileService->verifyNewEmail($token);

        if ($success) {
            return response()->json(['message' => 'Email verified successfully.']);
        } else {
            return response()->json(['message' => 'Verification link is invalid or has expired.'], 404);
        }
    }
}
