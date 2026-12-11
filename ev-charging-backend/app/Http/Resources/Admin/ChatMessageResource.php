<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChatMessageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'chat_session_id' => $this->chat_session_id,
            'sender_type' => $this->sender_type,
            'sender_id' => $this->sender_id,
            'sender_name' => $this->getSenderName(),
            'message' => $this->message,
            'is_read' => $this->is_read,
            'read_at' => $this->read_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /**
     * Get sender name based on sender type
     */
    private function getSenderName(): string
    {
        if ($this->sender_type === 'admin') {
            $admin = \App\Models\Admin::find($this->sender_id);
            return $admin ? $admin->full_name : 'Admin';
        } else {
            $member = \App\Models\Member::find($this->sender_id);
            return $member ? $member->full_name : 'Member';
        }
    }
}
