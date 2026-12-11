<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Auth\OTPRequest;
use App\Http\Requests\V1\Auth\ResetPasswordRequest;
use App\Models\PasswordResetOtp;
use App\Services\V1\Auth\UserAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Http\Requests\V1\Auth\LoginRequest;
use Symfony\Component\HttpFoundation\JsonResponse;
use Illuminate\Support\Facades\Mail;
use App\Mail\ResetPasswordOtpMail;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use App\Models\Member;

class MemberAuthController extends Controller
{
    protected $authService;

    // Inject the Service so we can use its logic
    public function __construct(UserAuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * POST /api/register
     * Handles validation and delegates creation to AuthService
     */
    public function register(Request $request)
    {
        // 1. Validate Request
        // 'confirmed' checks if 'password' matches 'password_confirmation'
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:members',
            'password' => 'required|string|min:6|confirmed',
            'refer_code' => 'nullable|string|exists:members,refer_code',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation Error',
                'errors' => $validator->errors()
            ], 422);
        }

        // 2. Call Service
        try {
            $result = $this->authService->register($request->all());

            return response()->json([
                'message' => 'User registered successfully',
                'data' => [
                    'member' => $result['member'],
                    'token' => $result['token']
                ]
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Registration Failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * POST /api/login
     */
    public function login(LoginRequest $request)
    {
        // 1. Validate
        // If validation fails, LoginRequest throws a ValidationException which Laravel handles automatically (returns 422).
        $credentials = $request->validated();

        // 2. Call Service
        $result = $this->authService->loginUser($credentials['email'], $credentials['password']);

        // 3. Handle Locked/Suspended Account (String return)
        if (is_string($result)) {
            return response()->json(['message' => $result], 403);
        }

        // 4. Handle Invalid Credentials (Null return)
        if (is_null($result)) {
            return response()->json(['message' => 'The provided credentials do not match our records.'], 401);
        }

        // 5. Success (Array return)
        return response()->json([
            'message' => 'Login successful',
            'data' => [
                'token' => $result['token'],
                'member' => $result['member'],
            ]
        ]);
    }

    //TO retrieve current user data with token
    public function refreshProfile(Request $request): JsonResponse
    {
        try {
            $userId = $request->user()->id;

            $member = $this->authService->getFreshProfile($userId);

            return response()->json([
                'message' => 'Profile refreshed',
                'data' => [
                    'token' => $request->bearerToken(),
                    'member' => $member
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to refresh profile',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function logout(Request $request): JsonResponse
    {
        // Delete access token
        $request->user()->currentAccessToken()->delete();

        // Return a success response to inform the frontend that the logout was completed.
        return response()->json(['message' => 'Successfully logged out']);
    }

    public function sendOtp(OTPRequest $request)
    {
        $request->validated();

        $otp = rand(100000, 999999);

        PasswordResetOtp::updateOrInsert(
            ['email' => $request->email],
            ['otp' => $otp, 'created_at' => now()]
        );

        Mail::to($request->email)->send(new ResetPasswordOtpMail($otp));

        return response()->json(['message' => 'OTP sent successfully'], 200);
    }

    public function resetWithOtp(ResetPasswordRequest $request)
    {
        $request->validated();

        $record = PasswordResetOtp::where('email', $request->email)->first();

        if (!$record || $record->otp != $request->otp) {
            return response()->json(['message' => 'Invalid OTP'], 400);
        }

        if (Carbon::parse($record->created_at)->addMinutes(15)->isPast()) {
            return response()->json(['message' => 'OTP expired'], 400);
        }

        $user = Member::where('email', $request->email)->first();
        $user->password = Hash::make($request->password);
        $user->save();

        PasswordResetOtp::where('email', $request->email)->delete();

        return response()->json(['message' => 'Password reset successfully'], 200);
    }

    public function getReferrals(Request $request)
    {
        $user = $request->user();
        $referrals = Member::where('referrer_id', $user->id)
            ->select('id', 'full_name', 'created_at')
            ->get();

        return response()->json([
            'message' => 'success',
            'refer_code' => $user->refer_code,
            'data' => $referrals,
            'user' => $user
        ]);
    }
}
