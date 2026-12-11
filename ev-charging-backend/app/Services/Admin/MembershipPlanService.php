<?php
namespace App\Services\Admin;

use App\Models\MembershipPlan;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Models\PlanBenefit;
use Illuminate\Support\Facades\DB; 

class MembershipPlanService
{
  /**
   * Get a paginated, searchable, filterable, and sortable list of plans.
   */
  public function listPlans(Request $request)
  {
    $query = MembershipPlan::query();

    // 1. Search (Name)
    if ($request->filled('search')) {
      $searchTerm = $request->input('search');
      $query->where('name', 'ilike', '%' . $searchTerm . '%');
    }

    // 2. Filter by Status
    if ($request->filled('status')) {
      $query->where('status', $request->input('status'));
    }

    // 3. Sorting
    $sortableColumns = ['id', 'name', 'price', 'duration_in_days', 'point_rate', 'status'];
    $sortBy = $request->input('sortBy', 'id');
    $sortDirection = $request->input('sortDirection', 'asc');

    if (in_array($sortBy, $sortableColumns)) {
      $query->orderBy($sortBy, $sortDirection);
    } else {
      $query->orderBy('id', 'asc');
    }

    $perPage = $request->input('perPage', 10);
    return $query->paginate($perPage);
  }

  /**
   * Soft delete a single plan (Only if inactive).
   */
  public function deletePlan(MembershipPlan $plan): bool
  {
    // Core Safety Rule: Cannot delete active plans as they might be purchasable.
    if ($plan->status === 'active') {
      throw ValidationException::withMessages([
        'plan' => ["Cannot delete '{$plan->name}'. It is an active plan. Please deactivate it first."]
      ]);
    }

    return $plan->delete();
  }

  /**
   * Bulk soft delete plans (Only if inactive).
   */
  public function bulkDeletePlans(array $ids): int
  {
    $plansToDelete = MembershipPlan::whereIn('id', $ids)->whereNull('deleted_at')->get();

    // Check for any active plans in the batch
    foreach ($plansToDelete as $plan) {
      if ($plan->status === 'active') {
        throw ValidationException::withMessages([
          'plans' => ["Cannot complete deletion. Plan '{$plan->name}' is currently active."]
        ]);
      }
    }

    return MembershipPlan::whereIn('id', $ids)->delete();
  }


  /**
   * Retrieves a single plan by its ID, including associated benefits.
   *
   * @param int $id The ID of the plan to retrieve.
   * @return MembershipPlan The requested plan model.
   * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the plan is not found.
   */
  public function getPlanById(int $id): MembershipPlan
  {
    // Eager loads the 'benefits' relationship to avoid N+1 queries later.
    return MembershipPlan::with('benefits')->findOrFail($id);
  }

  /**
   * Creates a new membership plan and its associated benefits.
   * Calculates the total duration in days before saving.
   *
   * @param array $data The validated data from the request.
   * @return MembershipPlan The newly created plan model.
   */
  public function createPlan(array $data): MembershipPlan
  {
    // Executes the operation within a database transaction to ensure data integrity.
    return DB::transaction(function () use ($data) {

      // 1. Calculate 'duration_in_days' based on value and unit.
      $data['duration_in_days'] = $this->calculateDurationInDays(
        $data['duration_value'],
        $data['duration_unit']
      );

      // 2. Create the main MembershipPlan record.
      $plan = MembershipPlan::create($data);

      // 3. Process and insert plan benefits if provided.
      if (!empty($data['plan_benefits'])) {
        $benefitsToInsert = array_map(function ($benefitText) use ($plan) {
          return [
            'membership_plan_id' => $plan->id,
            'benefit' => $benefitText,
          ];
        }, $data['plan_benefits']);

        // Bulk insert benefits for performance efficiency.
        PlanBenefit::insert($benefitsToInsert);
      }

      return $plan;
    });
  }

  /**
   * Updates an existing membership plan and synchronizes its benefits.
   * Recalculates the duration in days based on the new input.
   *
   * @param MembershipPlan $plan The plan model to update.
   * @param array $data The validated data containing updates.
   * @return MembershipPlan The updated plan model.
   */
  public function updatePlan(MembershipPlan $plan, array $data): MembershipPlan
  {
    // Executes within a transaction to ensure atomicity.
    return DB::transaction(function () use ($plan, $data) {

      // 1. Recalculate 'duration_in_days' as duration parameters might have changed.
      $data['duration_in_days'] = $this->calculateDurationInDays(
        $data['duration_value'],
        $data['duration_unit']
      );

      // 2. Update the plan attributes.
      $plan->update($data);

      // 3. Synchronize benefits: Delete all existing and recreate new ones.
      // This approach simplifies logic compared to tracking individual additions/removals.
      $plan->benefits()->delete();

      if (!empty($data['plan_benefits'])) {
        $benefitsToInsert = array_map(function ($benefitText) use ($plan) {
          return [
            'membership_plan_id' => $plan->id,
            'benefit' => $benefitText,
          ];
        }, $data['plan_benefits']);

        PlanBenefit::insert($benefitsToInsert);
      }

      return $plan;
    });
  }

  /**
   * Helper method to calculate total days based on unit.
   * Used for sorting and comparison purposes.
   *
   * @param int $value The duration value (e.g., 1, 6).
   * @param string $unit The duration unit ('day', 'month', 'year').
   * @return int The calculated total days.
   */
  private function calculateDurationInDays(int $value, string $unit): int
  {
    return match ($unit) {
      'day' => $value,
      'month' => $value * 30, // Approximation: 1 month = 30 days
      'year' => $value * 365, // Approximation: 1 year = 365 days
      default => $value,
    };
  }
}
