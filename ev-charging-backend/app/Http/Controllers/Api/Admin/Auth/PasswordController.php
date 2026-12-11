<?php

namespace App\Http\Controllers\Api\Admin\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\Admin\Auth\ForgotPasswordRequest;
use App\Http\Requests\Admin\Auth\ResetPasswordRequest;
use App\Services\Admin\AdminAuthService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Password;

class PasswordController extends Controller
{
    public function __construct(protected AdminAuthService $authService) {}

    // Handle forgot password request
    //   If validation fails, the code here will never run, and Laravel will automatically return a 422 error.
    //   If validation passes, can be 100% certain that the data inside $request is clean and valid.
    public function sendResetLink(ForgotPasswordRequest $request)
    {
        // Get email from validated request
        $email = $request->validated()['email'];

        // Invoke the new method on the AdminAuthService to handle the complex task of sending the email.
        $this->authService->sendPasswordResetLink($email);

        // return a confirm message
        return response()->json([
            'message' => 'If your email address exists in our system, you will receive a password recovery link.'
        ]);
    }

    /**
     * Handle a "reset password" request.
     */
    public function resetPassword(ResetPasswordRequest $request)
    {
        // Extract all validatad data from request
        $validatedData = $request->validated();

        // Invoke the new method on the AdminAuthService, passing the validated data.
        $status = $this->authService->resetPassword($validatedData);

        // Check the status returned from the service; proceed if it indicates success.
        if ($status === Password::PASSWORD_RESET) {
            // Return a 200 OK response to inform the frontend of the successful password reset.
            return response()->json(['message' => 'Your password has been reset successfully.']);
        }

        // If the status indicates failure, return a 422 error with a specific message for the frontend.
        return response()->json([
            'message' => 'The provided token is invalid or has expired.',
            'errors' => [
                'token' => [__($status)]
            ]
        ], 422);
    }
}
