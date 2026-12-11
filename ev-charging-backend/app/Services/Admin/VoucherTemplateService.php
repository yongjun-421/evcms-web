<?php

namespace App\Services\Admin;

use App\Models\VoucherTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VoucherTemplateService
{
  /**
   * List templates with search and sorting.
   */
  public function listTemplates($request)
  {
    $query = VoucherTemplate::query();

    if ($request->filled('search')) {
      $searchTerm = $request->input('search');
      $query->where('name', 'ilike', '%' . $searchTerm . '%');
    }

    if ($request->filled('claim_type') && $request->input('claim_type') !== 'All Types') {
      $query->where('claim_type', $request->input('claim_type'));
    }

    $sortBy = $request->input('sortBy', 'id');
    $sortDirection = $request->input('sortDirection', 'desc');

    switch ($sortBy) {
      // Case: Discount (Sort by the numerical value)
      case 'discount':
        // Logic:
        // 1. Sort by 'discount_type' (Alphabetical: 'fixed' < 'percentage').
        //    - ASC: Shows Fixed first, then Percentage.
        //    - DESC: Shows Percentage first, then Fixed.
        // 2. Sort by 'discount_value' to order the amounts/percentages correctly within their group.
        $query->orderBy('discount_type', $sortDirection)
          ->orderBy('discount_value', $sortDirection);
        break;

      // Case: Standard Columns
      default:
        if (Schema::hasColumn('voucher_templates', $sortBy)) {
          $query->orderBy($sortBy, $sortDirection);
        } else {
          $query->orderBy('created_at', 'desc');
        }
        break;
    }

    return $query->paginate($request->input('perPage', 10));
  }

  /**
   * Create a new template.
   */
  public function createTemplate(array $data)
  {
    return DB::transaction(function () use ($data) {
      $template = VoucherTemplate::create($data);
      $this->syncEligibilities($template, $data);
      return $template;
    });
  }

  /**
   * Update a template.
   */
  public function updateTemplate(VoucherTemplate $template, array $data)
  {
    return DB::transaction(function () use ($template, $data) {
      $template->update($data);

      // Sync Eligibilities (Delete old, create new)
      $template->eligibilities()->delete();
      $this->syncEligibilities($template, $data);

      return $template->refresh();
    });
  }

  /**
   * Delete a template.
   */
  public function deleteTemplate(VoucherTemplate $template)
  {
    $template->delete();
  }

  public function bulkDeleteTemplates(array $ids)
  {
    VoucherTemplate::whereIn('id', $ids)->delete();
  }

  /**
   * Helper to sync polymorphic eligibility rules.
   * Identical logic to VoucherService, applied to Template model.
   */
  private function syncEligibilities(VoucherTemplate $template, array $data)
  {
    // A. Tiers
    if (!empty($data['eligible_tiers'])) {
      foreach ($data['eligible_tiers'] as $tierId) {
        $template->eligibilities()->create(['membership_tier_id' => $tierId]);
      }
    }
    // B. Plans
    if (!empty($data['eligible_plans'])) {
      foreach ($data['eligible_plans'] as $planId) {
        $template->eligibilities()->create(['membership_plan_id' => $planId]);
      }
    }
    // C. Members
    if (!empty($data['specific_members'])) {
      foreach ($data['specific_members'] as $memberId) {
        $template->eligibilities()->create(['member_id' => $memberId]);
      }
    }
  }
}
