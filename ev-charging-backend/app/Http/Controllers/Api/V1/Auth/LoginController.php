<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Auth\LoginRequest;
use Illuminate\Http\JsonResponse;
use App\Services\V1\Auth\UserAuthService;

class LoginController extends Controller
{

    public function __construct(protected UserAuthService $authService) {}


    public function login(LoginRequest $request): JsonResponse
    {
        // Use LoginRequest to validate
        // If validation fails, the code will never even reach this point.
        // If it succeeds, safely get the 'email' and 'password' using $request->validated().
        $credentials = $request->validated();


        // AuthService
        // The controller passes the credentials to the AuthService's loginUser method and awaits the result.
        $result = $this->authService->loginUser($credentials['email'], $credentials['password']);


        // result return locked message
        if (is_string($result)) {
            return response()->json(['message' => $result], 403); 
        }

        // return based on result
        // If $result is null (meaning login failed), return an HTTP 401 (Unauthorized) error
        // with a clear error message.
        if (is_null($result)) {
            return response()->json(['message' => 'The provided credentials do not match our records.'], 401);
        }

        // If login is successful, return an HTTP 200 (OK) success response,
        return response()->json([
            'message' => 'Login successful',
            'data' => [
                'token' => $result['token'],
                'member' => $result['member'],
            ]
        ]);
    }
}
