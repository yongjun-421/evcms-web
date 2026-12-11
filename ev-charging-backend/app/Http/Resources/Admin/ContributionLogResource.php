<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContributionLogResource extends JsonResource
{
    /**
     * Transform the log into a readable format based on the source type.
     */
    public function toArray(Request $request): array
    {
        $description = 'Unknown Event';
        $type = 'Unknown';

        // Check Explicit Foreign Keys to determine type
        if ($this->member_id) {
            $type = 'New User Registration';
            $name = $this->member ? $this->member->full_name : 'Deleted User';
            $description = "Referred User: {$name} (ID: {$this->member_id})";
        } elseif ($this->charging_session_id) {
            $type = 'Charging Session';
            $description = "Session ID: #{$this->charging_session_id}";
        }

        return [
            'id' => $this->id,
            'event_timestamp' => $this->event_timestamp,
            'type' => $type,
            'description' => $description,
        ];
    }
}
