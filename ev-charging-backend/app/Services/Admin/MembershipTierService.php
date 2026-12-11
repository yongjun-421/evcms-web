<?php

namespace App\Services\Admin;

use App\Models\Member;
use App\Models\MembershipTier;
use App\Models\MembershipTierRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection; 

class MembershipTierService
{

  /**
   * Get a paginated, searchable, filterable, and sortable list of membership tiers.
   *
   * @param Request $request The request object containing query parameters.
   * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
   */
  public function listTiers($request)
  {
    // 1. Start a new database query from the 'MembershipTier' model.
    $query = MembershipTier::query();

    // 2. Search functionality. If the request URL includes a 'search' parameter (e.g., ?search=Gold), add a WHERE clause.
    if ($request->filled('search')) {
      $searchTerm = $request->input('search');
      $query->where('name', 'ilike', '%' . $searchTerm . '%');
    }

    // 3. Filter functionality. If the request includes a 'status' parameter (e.g., ?status=active), add an exact match WHERE clause.
    if($request->filled('status')){
      $query->where('status', $request->input('status'));
    }

    // 4. Sorting functionality. Allow the frontend to control sorting via 'sortBy' and 'sortDirection' parameters.
    //    provide a default sort ('id', 'asc') to ensure the result order is always consistent.
    $sortableColumns = ['id', 'name', 'start_point', 'end_point', 'discount_rate', 'status'];
    $sortBy = $request->input('sortBy', 'id');
    $sortDirection = $request->input('sortDirection', 'asc');

    // 3. Only apply the sorting if the requested 'sortBy' column exists in our whitelist.
    //    Otherwise, the default sort will be used.
    if(in_array($sortBy, $sortableColumns)){
      $query->orderBy($sortBy, $sortDirection);
    }else{
      $query->orderBy('id', 'asc');
    }


    $perPage = $request->input('perPage', 10);

    return $query->paginate($perPage);

  }
  /**
   * Soft deletes a single membership tier, but only if it is inactive.
   *
   * @param MembershipTier $tier The tier model instance to delete.
   * @return bool
   * @throws ValidationException
   */
  public function deleteTier(MembershipTier $tier): bool
  {
    // If the tier's status is 'active', throw a validation error.
    if ($tier->status === 'active') {
      throw ValidationException::withMessages([
        'tier' => ["Cannot delete '{$tier->name}'. It is an active tier. Please remove it from the point structure first."]
      ]);
    }

    // If the rule passes, perform the soft delete.
    return $tier->delete();
  }

  /**
   * Soft deletes multiple membership tiers, but only if they are all inactive.
   *
   * @param array $ids An array of tier IDs to delete.
   * @return int The number of records deleted.
   * @throws ValidationException
   */
  public function bulkDeleteTiers(array $ids): int
  {
    // 1. find tier to delete
    $tiersToDelete = MembershipTier::whereIn('id', $ids)
      ->whereNull('deleted_at')
      ->get();

    // If any id already deleted
    if (count($tiersToDelete) !== count($ids)) {
      // Throwing an error here is the strictest approach.
      throw ValidationException::withMessages([
        'tiers' => ["One or more of the provided tiers could not be found or have already been deleted."]
      ]);
    }

    // 2. The Core Safety Rule (for bulk operation)
    // Check if ANY of the selected tiers are active.
    foreach ($tiersToDelete as $tier) {
      if ($tier->status === 'active') {
        // If find even one active tier, stop the entire operation.
        throw ValidationException::withMessages([
          'tiers' => ["Cannot complete deletion. Tier '{$tier->name}' is currently active."]
        ]);
      }
    }

    // 3. If all checks pass, perform the bulk soft delete.
    //    use whereIn again on the model for efficiency.
    return MembershipTier::whereIn('id', $ids)->delete();
  }

  /**
   * Creates a new membership tier and its associated benefits.
   * The new tier will have a temporary status of 'inactive' and null point ranges.
   *
   * @param array $validatedData The validated data from StoreTierRequest.
   * @return MembershipTier The newly created tier model instance.
   */
  public function createTier(array $validatedData): MembershipTier
  {
    // Start a database transaction.
    return DB::transaction(function () use ($validatedData) {

      // 1. Create the main MembershipTier record.
      // set default values for point ranges and status.
      $tier = MembershipTier::create([
        'name' => $validatedData['name'],
        'color' => $validatedData['color'],
        'discount_rate' => $validatedData['discount_rate'],
        'description' => $validatedData['description'] ?? null,
        'status' => 'inactive', // New tiers are inactive by default.
        'start_point' => null,  
        'end_point' => null,
      ]);

      // 2. Check if 'benefits' were provided in the request.
      if (!empty($validatedData['benefits'])) {
        // Prepare the benefits data for insertion.
        $benefitsToInsert = array_map(function ($benefitText) use ($tier) {
          return [
            'membership_tier_id' => $tier->id,
            'benefit' => $benefitText,
          ];
        }, $validatedData['benefits']);

        // Use a single, efficient query to insert all benefits at once.
        DB::table('tier_benefits')->insert($benefitsToInsert);
      }

      // Return the created tier
      return $tier;
    });
  }

  /**
   * Updates an existing membership tier and synchronizes its benefits.
   * This method does NOT update point ranges.
   *
   * @param MembershipTier $tier The tier model instance to update.
   * @param array $validatedData The validated data from UpdateTierRequest.
   * @return MembershipTier The updated tier model instance.
   */
  public function updateTier(MembershipTier $tier, array $validatedData): MembershipTier
  {
    // Start a database transaction.
    return DB::transaction(function () use ($tier, $validatedData) {

      // 1. Update the main MembershipTier record's attributes.
      $tier->update([
        'name' => $validatedData['name'],
        'color' => $validatedData['color'],
        'discount_rate' => $validatedData['discount_rate'],
        'description' => $validatedData['description'] ?? null,
        'status' => $validatedData['status'],
      ]);

      // 2. Synchronize the benefits.
      // 2a. First, delete all existing benefits for this tier.
      $tier->benefits()->delete();

      // 2b. Then, if new benefits were provided, re-create them.
      if (!empty($validatedData['benefits'])) {
        $benefitsToInsert = array_map(function ($benefitText) use ($tier) {
          return [
            'benefit' => $benefitText,
          ];
        }, $validatedData['benefits']);

        // Use the relationship to create the new benefits.
        $tier->benefits()->createMany($benefitsToInsert);
      }

      // Return the tier instance.
      return $tier;
    });
  }

  /**
   * Adjusts the entire tier point range structure and recalculates member tiers.
   *
   * @param array $tierData The validated data from AdjustTierRangesRequest.
   * @return void
   * @throws ValidationException
   */
  public function adjustTierRanges(array $tierData): void
  {
    // Validation
    // Sort the incoming tier data by start_point to ensure correct order.
    $sortedTiers = collect($tierData)->sortBy('start_point')->values()->all();

    // Rule 1: The structure cannot be empty
    // It must start with 0.
    if (!empty($sortedTiers) && $sortedTiers[0]['start_point'] !== 0) {
      throw ValidationException::withMessages([
        'tiers' => ['The tier structure must start with a tier having a start_point of 0.']
      ]);
    }

    // Rule 2: Check for gaps and overlaps.
    for ($i = 0; $i < count($sortedTiers) - 1; $i++) {
      $current = $sortedTiers[$i];
      $next = $sortedTiers[$i + 1];

      // Highest tier can have null end_point
      if ($current['end_point'] === null) {
        throw ValidationException::withMessages([
          'tiers' => ["Only the highest tier can have a null end_point."]
        ]);
      }
      if ($next['start_point'] !== $current['end_point'] + 1) {
        throw ValidationException::withMessages([
          'tiers' => ["A point gap was detected after the tier ending at {$current['end_point']}."]
        ]);
      }
    }

    DB::transaction(function () use ($sortedTiers) {
      // Update Tiers and Deactivate Unused Ones
      $activeTierIds = Arr::pluck($sortedTiers, 'id');

      // Deactivate any tiers that are NOT in the submitted structure.
      MembershipTier::whereNotIn('id', $activeTierIds)
        ->update(['status' => 'inactive', 'start_point' => null, 'end_point' => null]);

      // Update the tiers that ARE in the structure.
      foreach ($sortedTiers as $data) {
        $tier = MembershipTier::find($data['id']);
        if ($tier) {
          $tier->update([
            'start_point' => $data['start_point'],
            'end_point' => $data['end_point'],
            'status' => 'active',
          ]);
        }
      }

      // Recalculate Member Tiers
      $this->recalculateMemberTiers();
    });
  }


  /**
   * Recalculates and updates the tier for every member based on the new structure.
   * This is a private helper method called by adjustTierRanges.
   */
  private function recalculateMemberTiers(): void
  {
    // 1. Get all active tiers with their new point ranges.
    $activeTiers = MembershipTier::where('status', 'active')
      ->orderBy('start_point')
      ->get();

    // If there are no active tiers, there's nothing to calculate.
    if ($activeTiers->isEmpty()) {
      return;
    }

    // 2. Get all members who have a points record.
    Member::with(['points', 'tierRecords' => function ($query) {
      $query->latest('start_date');
    }])
      ->whereHas('points')
      ->chunk(200, function (Collection $members) use ($activeTiers) {
        $now = now();
        $recordsToUpdate = [];
        $recordsToCreate = [];

        // 3. Loop through this chunk of members.
        foreach ($members as $member) {

          // If for some reason a member has no points record, skip them.
          if (!$member->points) {
            continue;
          }

          $currentPoints = $member->points->accumulated_points;
          $currentTierRecord = $member->tierRecords->first();

          // 4. Find the new tier for the member based on their points.
          $newTier = $activeTiers->first(function ($tier) use ($currentPoints) {
            return $currentPoints >= $tier->start_point && $currentPoints <= ($tier->end_point ?? PHP_INT_MAX);
          });

          // If no matching tier was found, can't proceed for this member.
          if (!$newTier) {
            continue;
          }

          // 5. If the tier has changed, prepare the updates.
          if (!$currentTierRecord || $currentTierRecord->membership_tier_id !== $newTier->id) {

            if ($currentTierRecord) {
              $recordsToUpdate[] = $currentTierRecord->id;
            }

            $recordsToCreate[] = [
              'member_id' => $member->id,
              'membership_tier_id' => $newTier->id,
              'tier_name' => $newTier->name,
              'start_date' => $now,
              'created_at' => $now,
              'updated_at' => $now,
            ];
          }
        }

        // 6. Perform bulk updates for efficiency.
        if (!empty($recordsToUpdate)) {
          MembershipTierRecord::whereIn('id', $recordsToUpdate)->update(['end_date' => $now]);
        }
        if (!empty($recordsToCreate)) {
          MembershipTierRecord::insert($recordsToCreate);
        }
      });
  }
}
