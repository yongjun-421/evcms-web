<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProgramTrackerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            // --- User Info ---
            'member_id' => $this->member_id,
            'member_name' => $this->member ? $this->member->full_name : 'Unknown',
            'member_email' => $this->member ? $this->member->email : '-', 

            // --- Program & Reward Info ---
            'program_id' => $this->program_id,
            'program_name' => $this->program ? $this->program->name : 'Unknown',
            'program_condition' => $this->program ? $this->program->condition_type : '-',
            'program_reward_issued_to' => $this->program ? $this->program->reward_issued_to : '-',
            'program_type' => $this->program ? $this->program->program_type : '-',

            // Reward Details
            'reward_voucher_id' => $this->program?->reward_voucher_id,
            'reward_voucher_name' => $this->program?->rewardVoucher?->name ?? 'Unknown',
            'reward_voucher_code' => $this->program?->rewardVoucher?->code ?? 'Unknown',

            // --- Progress Stats ---
            'progress_count' => $this->progress_count,
            'target_count' => $this->target_count,
            'percentage' => $this->target_count > 0
                ? min(100, round(($this->progress_count / $this->target_count) * 100))
                : 0,

            'status' => strtoupper($this->status),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // --- Logs ---
            'logs' => ContributionLogResource::collection($this->whenLoaded('logs')),
        ];
    }
}
