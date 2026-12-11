<?php

namespace App\Services\Admin;

use App\Models\Admin;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Illuminate\Support\Facades\Hash;
use App\Notifications\Admin\Profile\VerifyNewEmailNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;


/**
 * Class ProfileService.
 */
class ProfileService
{
  /**
   * Update the profile details for a given admin.
   *
   * @param Admin $admin The admin model to be updated.
   * @param array $data The validated data from the request.
   * @return Admin The updated admin model.
   */
  public function updateDetails(Admin $admin, array $data): Admin
  {
    $admin->update($data);

    // English: Return the updated admin model instance.
    return $admin;
  }

  public function updateAvatar(Admin $admin, UploadedFile $avatarFile): Admin
  {
    $currentAvatarPath = $admin->getRawOriginal('avatar_url');

    if ($currentAvatarPath) {
      Storage::disk('public')->delete($currentAvatarPath);
    }

    // Create an image manager instance using the common GD driver.
    $manager = new ImageManager(new Driver());

    // Read the image data from the uploaded file.
    $image = $manager->read($avatarFile);

    // crops and resizes the image to an exact 500x500 pixel square without distortion.
    //$image->resize(500, 500);

    // Change to 80% quality
    $processedImage = $image->toJpeg(80);

    // Generate a unique path for the new file.
    $newAvatarName = uniqid() . '.jpg';
    $newAvatarPath = 'avatars/' . $newAvatarName;

    // Use Storage's `put()` method to write our processed image data (`$processedImage`)
    // from memory to the specified path (`$newAvatarPath`).
    Storage::disk('public')->put($newAvatarPath, $processedImage);

    $admin->update(['avatar_url' => $newAvatarPath]);

    return $admin;
  }

  /**
   * 
   * Change the password for a given admin.
   *
   * @param Admin $admin The admin model.
   * @param string $newPassword The new plaintext password.
   * @return void
   */
  public function changePassword(Admin $admin, string $newPassword): void
  {
    // 1. Hash the new password using `Hash::make`.
    // 2. Update the user's `password` field.
    // 3. The `save()` method persists the changes to the database.
    $admin->password = Hash::make($newPassword);
    $admin->save();
  }

  /**
   * Handle the logic for an admin requesting an email change.
   *
   * @param Admin $admin The admin model.
   * @param string $newEmail The new email address.
   * @return void
   */
  public function RequestEmailChange(Admin $admin, string $newEmail): void
  {

    // Generate a secure, random, 64-character token.
    $token = Str::random(64);

    // - The first array is the "where" condition: it looks for a record by `admin_id`.
    // - The second array is the "data to update/insert":
    //   - If a record is found, it updates it with the new data.
    //   - If not found, it merges both arrays and inserts a new record.
    DB::table('pending_email_changes')->updateOrInsert(
      ['admin_id' => $admin->id],
      [
        'new_email' => $newEmail,
        'token' => $token,
        'created_at' => now(),
      ]
    );

    // Pass a new instance of our notification class with the token.
    // notify the new email string itself.
    (new \Illuminate\Support\Facades\Notification)->route('mail', $newEmail)
      ->notify(new VerifyNewEmailNotification($token));
  }

  public function verifyNewEmail(string $token): bool
  {
    // Get Record
    $pendingChange = DB::table('pending_email_changes')->where('token', $token)->first();

    // If no record is found, the verification fails.
    if (!$pendingChange) {
      return false;
    }

    // Check if the token has expired (we set a 60-minute expiry).
    $expiryTime = Carbon::parse($pendingChange->created_at)->addMinutes(60);
    if (now()->greaterThan($expiryTime)) {

      DB::table('pending_email_changes')->where('token', $token)->delete();
      return false;
    }

    // Find the admin account associated with this token.
    $admin = Admin::find($pendingChange->admin_id);
    if (! $admin) {
      // If the admin doesn't exist (might have been deleted), also delete the pending record and return failure.
      DB::table('pending_email_changes')->where('token', $token)->delete();
      return false;
    }

    // All validations passed! Update the email address in the `admins` table.
    $admin->email = $pendingChange->new_email;
    $admin->save();

    // Delete the used pending change record.
    DB::table('pending_email_changes')->where('token', $token)->delete();

    return true;
  }
}
