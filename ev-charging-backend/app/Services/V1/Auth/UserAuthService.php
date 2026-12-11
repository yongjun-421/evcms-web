<?php

namespace App\Services\V1\Auth;

use App\Models\Member;
use App\Models\MemberPoint;
use App\Models\Wallet;
use App\Models\NotificationSetting;
use App\Services\PromotionService;
use Exception;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserAuthService
{
  public function __construct(protected PromotionService $promotionService) {}

  public function loginUser(string $email, string $password): array|string|null
  {
    $member = Member::where('email', $email)->first();

    if (!$member) {
      return null;
    }

    if (!Hash::check($password, $member->password)) {

      return null;
    }

    // if ($member->failed_login_attempts > 0) {
    //   $member->failed_login_attempts = 0;
    //   $member->save();
    // }

    // Create a token 
    $token = $member->createToken('user-login-token')->plainTextToken;

    return [
      'token' => $token,
      'member' => $member,
    ];
  }

  public function register(array $data): array|string|null
  {
    DB::beginTransaction();

    try {
      // 1. Generate unique referral code
      $newReferralCode = $this->generateUniqueReferralCode();
      $referrer = !empty($data['refer_code'])
        ? Member::where('refer_code', $data['refer_code'])->first()
        : null;
      $referrerId = $referrer?->id;
      // 2. Create Member
      $member = Member::create([
        'full_name' => $data['name'],
        'email' => $data['email'],
        'password' => Hash::make($data['password']),
        'phone_no' => $data['phone_no'] ?? '',
        'refer_code' => $newReferralCode,
        'referrer_id' => $referrerId,
        'status' => 'Active',
      ]);

      NotificationSetting::create([
        'member_id'             => $member->id,
        'device_token'          => null,
        'allow_all'             => true,
        'account_updates'       => true,
        'charging_updates'      => true,
        'reservation_updates'   => true,
      ]);

      // 3. Create Wallet
      Wallet::create([
        'member_id' => $member->id,
        'balance' => 0.00,
        'currency' => 'MYR',
        'status' => 'active'
      ]);

      // 4. Create Points
      MemberPoint::create([
        'member_id' => $member->id,
        'accumulated_points' => 0,
        'available_points' => 0
      ]);

      $this->promotionService->handleTrigger('ON_REGISTRATION', $member);
      if ($referrer) {
        $this->promotionService->handleTrigger('ON_X_REFERRED_REGISTRATIONS', $referrer);
      }

      // Commit changes
      DB::commit();
      $token = $member->createToken('user-login-token')->plainTextToken;

      return [
        'token' => $token,
        'member' => $member,
      ];
    } catch (Exception $e) {
      // Rollback on any error
      DB::rollBack();
      throw $e; // Re-throw so controller handles the error message
    }
  }

  public function getFreshProfile(int $memberId): Member
  {
    return Member::findOrFail($memberId);

    // If you later want to include Wallet/Points in the 'member' object:
    // return Member::with(['wallet', 'points'])->findOrFail($memberId);
  }


  private function generateUniqueReferralCode(): string
  {
    do {
      $code = strtoupper(Str::random(8));
    } while (Member::where('refer_code', $code)->exists());

    return $code;
  }
}
