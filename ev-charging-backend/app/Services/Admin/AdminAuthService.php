<?php

namespace App\Services\Admin;

use App\Models\Admin;
use App\Notifications\Admin\Auth\AccountLockedNotification;
use App\Notifications\Admin\Auth\ForgotPasswordNotification;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;



class AdminAuthService
{

  // Set the Max login attemps
  private const MAX_LOGIN_ATTEMPTS = 5;

  /**
   * Attempt to authenticate and log in an admin.
   * Core method of service. It accepts two parameters: email and password.
   * On success, it returns an array containing the token and admin information.
   * On failure, it returns null.
   *
   * @param string $email
   * @param string $password
   * @return array|string|null
   */
  public function loginAdmin(string $email, string $password): array|string|null
  {

    // find first match admin email
    $admin = Admin::where('email', $email)->first();

    // check admin exist
    if (!$admin) {
      return null;
    }


    // check locked acc
    if ($admin->locked_at) {

      // if acc is lock, force to change password
      return 'Your account has been locked. Please click the \'Forgot Password\' button to reset your password and unlock your account.';
    }

    // check password match
    if (!Hash::check($password, $admin->password)) {
      $admin->increment('failed_login_attempts');

      // If reach max attempts
      if ($admin->failed_login_attempts >= self::MAX_LOGIN_ATTEMPTS) {

        // Step 1: Lock the account
        $admin->locked_at = now();
        $admin->save();

        // Step 2: Immediately generate a password reset token for this user
        $token = Password::getRepository()->create($admin);

        // Step 3: Send the "Account Locked" notification email, now with the token
        $admin->notify(new AccountLockedNotification($token));

        // Step 4: Return the message
        return 'Your account has been locked due to too many failed login attempts. An email has been sent to you to unlock it.';
      }

      return null;
    }

    if ($admin->status === 'inactive') {
      throw ValidationException::withMessages([
        'email' => ['Your account is inactive. Please contact the system administrator.'],
      ]);
    }

    // If login success, clear attempts
    if ($admin->failed_login_attempts > 0) {
      $admin->failed_login_attempts = 0;
      $admin->save();
    }
    
    // Create a token 
    $token = $admin->createToken('admin-login-token')->plainTextToken;

    // Return the successful result.
    return [
      'token' => $token,
      'admin' => $admin,
    ];
  }

  /**
   * Generate and send a password reset link to the admin.
   *
   * @param string $email The email address of the admin.
   * @return void
   */
  public function sendPasswordResetLink(string $email): void
  {
    //email
    //check db
    //IF exist send email ELSE do nothing

    // check admin table email attribute
    // where email match
    // return first match
    $admin = Admin::where('email', $email)->first();

    if ($admin) {
      // Generate a new password reset token for the specified admin.
      $token = Password::getRepository()->create($admin);

      // Dispatch the ForgotPasswordNotification to the admin, passing the generated token.
      $admin->notify(new ForgotPasswordNotification($token));
    }
  }

  /**
   * Reset the admin's password and unlock the account.
   *
   * @param array $validatedData The validated data from the request, containing token and password.
   * @return string The status of the password reset attempt.
   */
  public function resetPassword(array $credentials): string
  {
    // Invoke the built-in Password Broker to handle the entire reset process.
    $status = Password::broker('admins')->reset(
      $credentials,
      // Provide a callback function to execute upon successful token validation.
      function ($admin, $newPassword) {
        // Set new password
        $admin->password = Hash::make($newPassword);

        // Unlock acc
        $admin->locked_at = null;
        $admin->failed_login_attempts = 0;

        // Save change
        $admin->save();
      }
    );
    return $status;
  }
}
