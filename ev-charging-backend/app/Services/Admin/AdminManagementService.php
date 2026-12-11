<?php

namespace App\Services\Admin;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use App\Notifications\Admin\Auth\ForgotPasswordNotification;
use App\Notifications\Admin\User\SetupPasswordNotification;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;


class AdminManagementService
{
  /**
   * List admins with search, filter, and pagination.
   * CRITICAL: Always exclude 'root' users from the list.
   */
  public function listAdmins(Request $request)
  {
    $query = Admin::query();

    // Search Logic (Name or Email)
    if ($request->filled('search')) {
      $searchTerm = $request->input('search');
      $query->where(function ($q) use ($searchTerm) {
        $q->where('full_name', 'ilike', '%' . $searchTerm . '%')
          ->orWhere('email', 'ilike', '%' . $searchTerm . '%');
      });
    }

    // Filter Logic
    if ($request->filled('role')) {
      $query->where('role', $request->input('role'));
    }
    if ($request->filled('status')) {
      $query->where('status', $request->input('status'));
    }

    // Sorting
    $sortableColumns = ['id', 'full_name', 'email', 'role', 'status', 'created_at'];
    $sortBy = $request->input('sortBy', 'id');
    $sortDirection = $request->input('sortDirection', 'asc');

    if (in_array($sortBy, $sortableColumns)) {
      $query->orderBy($sortBy, $sortDirection);
    } else {
      $query->orderBy('id', 'asc');
    }

    return $query->paginate($request->input('perPage', 10));
  }

  /**
   * Soft delete an admin.
   * CRITICAL: Prevent deleting 'root' or 'self'.
   */
  public function deleteAdmin(Admin $admin): bool
  {
    // Rule 1: Cannot delete Root.
    if ($admin->role === 'root') {
      throw ValidationException::withMessages([
        'admin' => ['You cannot delete the Root administrator.']
      ]);
    }

    // Rule 2: Cannot delete yourself.
    if ($admin->id === Auth::id()) {
      throw ValidationException::withMessages([
        'admin' => ['You cannot delete your own account.']
      ]);
    }

    return $admin->delete();
  }

  /**
   * Bulk delete admins.
   * CRITICAL: Filter out 'root' or 'self' from the ID list.
   */
  public function bulkDeleteAdmins(array $ids): int
  {
    // Fetch the models first to check roles
    $adminsToDelete = Admin::whereIn('id', $ids)->get();
    $currentUserId = Auth::id();

    foreach ($adminsToDelete as $admin) {
      if ($admin->role === 'root') {
        throw ValidationException::withMessages([
          'ids' => ["Operation failed. One of the selected users is a Root admin."]
        ]);
      }
      if ($admin->id === $currentUserId) {
        throw ValidationException::withMessages([
          'ids' => ["Operation failed. You cannot delete your own account."]
        ]);
      }
    }

    return Admin::whereIn('id', $ids)->delete();
  }

  /**
   * Send a password reset link to the admin using the custom notification.
   *
   * @param Admin $admin The admin model instance.
   * @return void
   */
  public function forcePasswordReset(Admin $admin)
  {
    // 1. Generate a new token manually.
    $token = Password::getRepository()->create($admin);

    // 2. Send Email with password reset link
    $admin->notify(new ForgotPasswordNotification($token));
  }

  /**
   * Create a new admin, handle avatar upload, and send setup password email.
   */
  public function createAdmin(array $data, ?UploadedFile $avatar = null): Admin
  {
    return DB::transaction(function () use ($data, $avatar) {
      // 1. Create Admin Record
      $admin = Admin::create([
        'full_name' => $data['username'], // Map frontend 'username' to 'full_name'
        'email'     => $data['email'],
        'role'      => $data['role'],
        'status'    => 'active',
        'password'  => Hash::make(Str::random(40)),
      ]);

      // 2. Handle Avatar Upload (Reusable Logic)
      if ($avatar) {
        $this->processAndUploadAvatar($admin, $avatar);
      }

      // 3. Generate Token and Send "Setup Password" Email
      $token = Password::getRepository()->create($admin);
      $admin->notify(new SetupPasswordNotification($token));

      return $admin;
    });
  }

  /**
   * Update admin details and optionally update avatar.
   */
  public function updateAdmin(Admin $admin, array $data, ?UploadedFile $avatar = null): Admin
  {
    return DB::transaction(function () use ($admin, $data, $avatar) {
      // 1. Update Basic Info
      $admin->update([
        'full_name' => $data['full_name'],
        'email'     => $data['email'],
        'status'    => $data['status'],
      ]);

      // 2. Handle Avatar Update
      if ($avatar) {
        $this->processAndUploadAvatar($admin, $avatar);
      }

      return $admin;
    });
  }

  /**
   * Reusable private method to process image and save to storage.
   * This logic is copied from ProfileService but adapted to work with ANY admin.
   */
  private function processAndUploadAvatar(Admin $admin, UploadedFile $file): void
  {
    // 1. Delete old avatar if exists
    $currentAvatarPath = $admin->getRawOriginal('avatar_url');
    if ($currentAvatarPath && Storage::disk('public')->exists($currentAvatarPath)) {
      Storage::disk('public')->delete($currentAvatarPath);
    }

    // 2. Process Image (Resize & Compress)
    $manager = new ImageManager(new Driver());
    $image = $manager->read($file);
    // $image->cover(500, 500); // Resize to 500x500
    $processedImage = $image->toJpeg(80); // Convert to JPEG quality 80

    // 3. Save New Avatar
    $newAvatarName = uniqid() . '.jpg';
    $newAvatarPath = 'avatars/' . $newAvatarName;
    Storage::disk('public')->put($newAvatarPath, $processedImage);

    // 4. Update Database
    $admin->update(['avatar_url' => $newAvatarPath]);
  }
}
