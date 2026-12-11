<?php

namespace App\Http\Controllers\Api\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Auth\LoginRequest;
use App\Services\Admin\AdminAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    //Dependency Injection
    //When create LoginController instance automatic create AuthService instance
    public function __construct(protected AdminAuthService $authService) {}

    /**
     * Handle an admin login request.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        // Use LoginRequest to validate
        // If validation fails, the code will never even reach this point.
        // If it succeeds, safely get the 'email' and 'password' using $request->validated().
        $credentials = $request->validated();


        // AuthService
        // The controller passes the credentials to the AuthService's loginAdmin method and awaits the result.
        $result = $this->authService->loginAdmin($credentials['email'], $credentials['password']);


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
        // packaging the token and admin info from the AuthService into a JSON payload for the frontend.
        return response()->json([
            'message' => 'Login successful',
            'data' => [
                'token' => $result['token'],
                'admin' => $result['admin'],
            ]
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        // Delete access token
        $request->user()->currentAccessToken()->delete();

        // Return a success response to inform the frontend that the logout was completed.
        return response()->json(['message' => 'Successfully logged out']);
    }
}
