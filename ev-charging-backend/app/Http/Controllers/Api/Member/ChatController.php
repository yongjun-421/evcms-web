<?php

namespace App\Http\Controllers\Api\Member;

use App\Http\Controllers\Controller;
use App\Models\ChatSession;
use App\Models\ChatMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    /**
     * Get or create chat session for current member
     */
    public function getOrCreateSession()
    {
        $member = Auth::guard('sanctum')->user();
        
        // Get existing open session or create new one
        $session = ChatSession::where('member_id', $member->id)
            ->active()
            ->where('status', '!=', 'resolved')
            ->first();
        
        if (!$session) {
            $session = ChatSession::create([
                'member_id' => $member->id,
                'status' => 'open',
                'last_activity_at' => now(),
            ]);
        }
        
        return response()->json([
            'data' => [
                'id' => $session->id,
                'status' => $session->status,
                'created_at' => $session->created_at,
            ]
        ]);
    }
    
    /**
     * Get messages for member's chat session
     */
    public function getMessages($sessionId)
    {
        $member = Auth::guard('sanctum')->user();
        
        $session = ChatSession::where('id', $sessionId)
            ->where('member_id', $member->id)
            ->firstOrFail();
        
        $messages = $session->messages()
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($message) {
                return [
                    'id' => $message->id,
                    'message' => $message->message,
                    'sender_type' => $message->sender_type,
                    'created_at' => $message->created_at,
                    'is_read' => $message->is_read,
                ];
            });
        
        // Mark admin messages as read
        $session->messages()
            ->where('sender_type', 'admin')
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);
        
        // Reset unread count for member
        $session->update(['unread_member_count' => 0]);
        
        return response()->json(['data' => $messages]);
    }
    
    /**
     * Save message (called from socket server or as backup)
     */
    public function saveMessage(Request $request, $sessionId)
    {
        $request->validate([
            'message' => 'required|string|max:5000',
            'sender_type' => 'required|in:admin,member',
            'sender_id' => 'required|integer',
        ]);
        
        $member = Auth::guard('sanctum')->user();
        
        $session = ChatSession::where('id', $sessionId)
            ->where('member_id', $member->id)
            ->firstOrFail();
        
        $message = ChatMessage::create([
            'chat_session_id' => $sessionId,
            'sender_type' => $request->sender_type,
            'sender_id' => $request->sender_id,
            'message' => $request->message,
        ]);
        
        // Update session
        $session->update([
            'last_message_at' => now(),
            'last_activity_at' => now(),
        ]);
        
        // Increment unread count
        if ($request->sender_type === 'member') {
            $session->increment('unread_admin_count');
        } else {
            $session->increment('unread_member_count');
        }
        
        return response()->json([
            'message' => 'Message saved successfully',
            'data' => [
                'id' => $message->id,
                'created_at' => $message->created_at,
            ]
        ], 201);
    }
    
    /**
     * Get member's chat history
     */
    public function history()
    {
        $member = Auth::guard('sanctum')->user();
        
        $sessions = ChatSession::where('member_id', $member->id)
            ->with('latestMessage')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($session) {
                return [
                    'id' => $session->id,
                    'status' => $session->status,
                    'last_message' => $session->latestMessage?->message,
                    'last_message_at' => $session->last_message_at,
                    'created_at' => $session->created_at,
                    'resolved_at' => $session->resolved_at,
                ];
            });
        
        return response()->json(['data' => $sessions]);
    }
}
