<?php

namespace App\Services\Admin;

use App\Models\Program;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Schema;

class ProgramService
{
  public function listPrograms($request)
  {
    $query = Program::query()->with('rewardVoucher'); // Eager load voucher

    // 1. Search
    if ($request->filled('search')) {
      $query->where('name', 'ilike', '%' . $request->input('search') . '%');
    }

    // 2. Filter Status
    if ($request->filled('status') && $request->input('status') !== 'All Status') {
      $query->where('status', $request->input('status'));
    }

    // 3. Sorting
    $sortBy = $request->input('sortBy', 'id');
    $sortDirection = $request->input('sortDirection', 'desc');

    if ($sortBy === 'voucher_name') {
      // Sort by related voucher name
      $query->leftJoin('vouchers', 'programs.reward_voucher_id', '=', 'vouchers.id')
        ->select('programs.*') // Avoid column collision
        ->orderBy('vouchers.name', $sortDirection);
    } elseif (Schema::hasColumn('programs', $sortBy)) {
      $query->orderBy($sortBy, $sortDirection);
    } else {
      $query->orderBy('created_at', 'desc');
    }

    return $query->paginate($request->input('perPage', 10));
  }

  public function createProgram(array $data)
  {
    // Auto-determine Program Type based on Condition
    $data['program_type'] = $this->determineProgramType($data['condition_type']);

    return Program::create($data);
  }

  public function updateProgram(Program $program, array $data)
  {
    // Recalculate type just in case condition changed (though validation prevents it if active)
    $data['program_type'] = $this->determineProgramType($data['condition_type']);

    $program->update($data);
    return $program;
  }

  public function deleteProgram(Program $program)
  {
    // Protection: Cannot delete active programs
    if ($program->status === 'active') {
      throw ValidationException::withMessages([
        'program' => ['Cannot delete an Active program. Please deactivate it first.']
      ]);
    }

    $program->delete();
  }

  public function bulkDeletePrograms(array $ids)
  {
    foreach ($ids as $id) {
      $program = Program::find($id);
      if ($program) {
        $this->deleteProgram($program);
      }
    }
  }

  /**
   * Helper to map condition to type.
   */
  private function determineProgramType(string $condition): string
  {
    $referralConditions = [
      'ON_REFERRED_USER_REGISTRATION',
      'ON_REFERRED_USER_FIRST_CHARGE',
      'ON_X_REGISTRATIONS',
      'ON_X_REFERRAL_CHARGES'
    ];

    return in_array($condition, $referralConditions) ? 'referral' : 'personal';
  }
}
