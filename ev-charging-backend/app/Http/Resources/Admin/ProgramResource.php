<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class ProgramResource extends JsonResource
{
  public function toArray(Request $request): array
  {
    // Check voucher health for UI warning
    $voucherWarning = null;
    if ($this->rewardVoucher) {

      if ($this->rewardVoucher->end_date && Carbon::now()->gt($this->rewardVoucher->end_date)) {
        $voucherWarning = 'Voucher Expired';
      } elseif ($this->rewardVoucher->status !== 'active') {
        $voucherWarning = 'Voucher is Inactive';
      } elseif ($this->rewardVoucher->total_stock !== null && $this->rewardVoucher->stock_left <= 0) {
        $voucherWarning = 'Out of Stock';
      } elseif ($this->rewardVoucher->total_stock !== null && $this->rewardVoucher->stock_left < ($this->rewardVoucher->total_stock * 0.2)) {
        $voucherWarning = 'Low Stock (<20%)';
      }
    } else {
      $voucherWarning = 'No Voucher Linked';
    }

    return [
      'id' => $this->id,
      'name' => $this->name,
      'description' => $this->description,
      'status' => $this->status,
      'program_type' => $this->program_type, // 'personal' or 'referral'

      'start_date' => $this->start_date,
      'end_date' => $this->end_date,

      'condition_type' => $this->condition_type,
      'condition_display' => $this->formatCondition(), // Helper below
      'sessions_required' => $this->sessions_required,
      'users_required' => $this->users_required,

      'reward_issued_to' => $this->reward_issued_to,
      'reward_voucher_id' => $this->reward_voucher_id,
      'reward_voucher_name' => $this->rewardVoucher?->name,

      'has_participants' => $this->trackers_count > 0,

      // Frontend uses this to show Yellow Warning Icon
      'voucher_warning' => $voucherWarning,
    ];
  }

  /**
   * Helper to format the condition type into a human-readable string.
   * Covers all 7 supported trigger types.
   */
  private function formatCondition(): string
  {
    return match ($this->condition_type) {
      // Personal Milestones
      'ON_REGISTRATION' => 'New User Registration',
      'ON_FIRST_CHARGE' => 'User\'s First Charge',
      'ON_X_CHARGES' => "Complete {$this->sessions_required} Charging Sessions",

      // Referral Milestones
      'ON_REFERRED_USER_REGISTRATION' => 'Referred User Registration',
      'ON_REFERRED_USER_FIRST_CHARGE' => 'Referred User\'s First Charge',
      'ON_X_REGISTRATIONS' => "Refer {$this->users_required} New Users",
      'ON_X_REFERRAL_CHARGES' => "Referred Users Complete {$this->sessions_required} Charges",

      // Fallback
      default => str_replace('_', ' ', $this->condition_type),
    };
  }
}
