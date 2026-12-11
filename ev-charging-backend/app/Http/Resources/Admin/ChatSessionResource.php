<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChatSessionResource extends JsonResource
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
            'member' => [
                'id' => $this->member->id,
                'full_name' => $this->member->full_name,
                'email' => $this->member->email,
                'phone_no' => $this->member->phone_no,
                'status' => $this->member->status,
            ],
            'admin' => $this->when($this->admin, [
                'id' => $this->admin?->id,
                'full_name' => $this->admin?->full_name,
            ]),
            'status' => $this->status,
            'last_message' => $this->when($this->latestMessage, [
                'message' => $this->latestMessage?->message,
                'sender_type' => $this->latestMessage?->sender_type,
                'created_at' => $this->latestMessage?->created_at,
            ]),
            'last_message_at' => $this->last_message_at,
            'last_activity_at' => $this->last_activity_at,
            'resolved_at' => $this->resolved_at,
            'archived_at' => $this->archived_at,
            'unread_admin_count' => $this->unread_admin_count,
            'unread_member_count' => $this->unread_member_count,
            'messages' => $this->when($this->relationLoaded('messages'), 
                ChatMessageResource::collection($this->messages)
            ),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
