<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\ChatSessionResource;
use App\Http\Resources\Admin\ChatMessageResource;
use App\Models\ChatSession;
use App\Models\ChatMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class ChatController extends Controller
{
    /**
     * Get all chat sessions with filters
     */
    public function index(Request $request)
    {
        $query = ChatSession::with(['member', 'admin', 'latestMessage'])
            ->active();

        // Search by username
        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('member', function ($q) use ($search) {
                $q->where('full_name', 'ILIKE', "%{$search}%")
                  ->orWhere('email', 'ILIKE', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            // By default, exclude resolved and closed sessions from active list (they go to history)
            $query->whereNotIn('status', ['resolved', 'closed']);
        }

        // Filter by date
        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Sort
        $sortBy = $request->get('sort_by', 'last_activity_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $perPage = $request->get('per_page', 15);
        $sessions = $query->paginate($perPage);

        return ChatSessionResource::collection($sessions);
    }

    /**
     * Get resolved chat sessions (for history)
     */
    public function archived(Request $request)
    {
        // Show only resolved chats for history (not closed/archived)
        $query = ChatSession::with(['member', 'admin', 'latestMessage'])
            ->where('status', 'resolved');

        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('member', function ($q) use ($search) {
                $q->where('full_name', 'ILIKE', "%{$search}%")
                  ->orWhere('email', 'ILIKE', "%{$search}%");
            });
        }

        // Sort by resolved_at or archived_at (whichever is available)
        $sortBy = $request->get('sort_by', 'resolved_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        // Handle different sort fields
        if ($sortBy === 'duration') {
            // Sort by actual duration (resolved_at - created_at or archived_at - created_at)
            // Use EXTRACT(EPOCH FROM ...) to get duration in seconds for proper sorting
            $query->orderByRaw(
                'EXTRACT(EPOCH FROM (COALESCE(resolved_at, archived_at) - created_at)) ' . strtoupper($sortOrder)
            );
        } elseif ($sortBy === 'resolved_at') {
            // If sorting by resolved_at timestamp, handle nulls (order archived_at as fallback)
            $query->orderByRaw('COALESCE(resolved_at, archived_at) ' . strtoupper($sortOrder));
        } elseif ($sortBy === 'created_at') {
            $query->orderBy('created_at', $sortOrder);
        } elseif ($sortBy === 'member_name') {
            // Sort by member full name using subquery to avoid join conflicts with eager loading
            $query->orderBy(
                DB::raw('(SELECT full_name FROM members WHERE members.id = chat_sessions.member_id)'),
                $sortOrder
            );
        } elseif ($sortBy === 'status') {
            $query->orderBy('status', $sortOrder);
        } else {
            $query->orderBy('archived_at', $sortOrder);
        }

        $perPage = $request->get('per_page', 15);
        $sessions = $query->paginate($perPage);

        return ChatSessionResource::collection($sessions);
    }

    /**
     * Get single chat session with messages
     */
    public function show($id)
    {
        $session = ChatSession::with(['member', 'admin', 'messages'])->findOrFail($id);
        
        // Mark admin messages as read
        $session->messages()
            ->where('sender_type', 'member')
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);
        
        // Reset unread count for admin
        $session->update(['unread_admin_count' => 0]);

        return new ChatSessionResource($session);
    }

    /**
     * Get messages for a chat session
     */
    public function messages($id, Request $request)
    {
        $session = ChatSession::findOrFail($id);
        
        $perPage = $request->get('per_page', 50);
        $messages = $session->messages()->paginate($perPage);

        return ChatMessageResource::collection($messages);
    }

    /**
     * Store a new message
     */
    public function storeMessage(Request $request, $id)
    {
        $request->validate([
            'message' => 'required|string|max:5000',
            'sender_type' => 'required|in:admin,member',
            'sender_id' => 'required|integer',
        ]);

        $session = ChatSession::findOrFail($id);

        $message = ChatMessage::create([
            'chat_session_id' => $id,
            'sender_type' => $request->sender_type,
            'sender_id' => $request->sender_id,
            'message' => $request->message,
        ]);

        // Update session timestamps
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

        // Refresh session to get updated timestamps
        $session->refresh();

        return response()->json([
            'message' => 'Message saved successfully',
            'data' => [
                'message' => new ChatMessageResource($message),
                'session' => [
                    'id' => $session->id,
                    'last_activity_at' => $session->last_activity_at,
                    'status' => $session->status,
                ]
            ],
        ], 201);
    }

    /**
     * Create a new chat session (webhook endpoint for socket server)
     */
    public function createSession(Request $request)
    {
        $request->validate([
            'member_id' => 'required|integer|exists:members,id',
            'member_name' => 'nullable|string|max:255',
        ]);

        // Check if member already has an open session
        $existingSession = ChatSession::where('member_id', $request->member_id)
            ->where('status', '!=', 'resolved')
            ->whereNull('archived_at')
            ->first();

        if ($existingSession) {
            return response()->json([
                'session_id' => $existingSession->id,
                'message' => 'Using existing open session',
            ], 200);
        }

        // Create new session
        $session = ChatSession::create([
            'member_id' => $request->member_id,
            'status' => 'open',
            'last_activity_at' => now(),
        ]);

        return response()->json([
            'session_id' => $session->id,
            'message' => 'Chat session created successfully',
        ], 201);
    }

    /**
     * Update chat status
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:open,resolved,escalated,closed',
        ]);

        $session = ChatSession::findOrFail($id);
        
        $updateData = ['status' => $request->status];
        
        if ($request->status === 'resolved') {
            $updateData['resolved_at'] = now();
        }

        $session->update($updateData);

        return response()->json([
            'message' => 'Chat status updated successfully',
            'data' => new ChatSessionResource($session->fresh(['member', 'admin', 'latestMessage'])),
        ]);
    }

    /**
     * Webhook endpoint to update chat status (for auto-resolve - no auth required)
     */
    public function webhookUpdateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:open,resolved,escalated,closed',
        ]);

        $session = ChatSession::findOrFail($id);
        
        $updateData = ['status' => $request->status];
        
        if ($request->status === 'resolved') {
            $updateData['resolved_at'] = now();
        }

        $session->update($updateData);

        return response()->json([
            'message' => 'Chat status updated successfully',
            'data' => [
                'id' => $session->id,
                'status' => $session->status,
                'resolved_at' => $session->resolved_at,
            ],
        ]);
    }

    /**
     * Webhook endpoint to archive chat session (for auto-resolve - no auth required)
     */
    public function webhookArchive($id)
    {
        $session = ChatSession::findOrFail($id);
        
        if (!$session->archived_at) {
            // Change status to 'closed' when archiving
            $session->update([
                'archived_at' => now(),
                'status' => 'closed'
            ]);
        }

        return response()->json([
            'message' => 'Chat session archived successfully',
            'data' => [
                'id' => $session->id,
                'archived_at' => $session->archived_at,
                'status' => $session->status,
            ],
        ]);
    }

    /**
     * Assign admin to chat
     */
    public function assignAdmin(Request $request, $id)
    {
        $request->validate([
            'admin_id' => 'required|exists:admins,id',
        ]);

        $session = ChatSession::findOrFail($id);
        $session->update(['admin_id' => $request->admin_id]);

        return response()->json([
            'message' => 'Admin assigned successfully',
            'data' => new ChatSessionResource($session->fresh(['member', 'admin', 'latestMessage'])),
        ]);
    }

    /**
     * Get unread count
     */
    public function unreadCount()
    {
        $count = ChatSession::active()
            ->where('unread_admin_count', '>', 0)
            ->count();

        return response()->json(['unread_count' => $count]);
    }

    /**
     * Export chat transcript as PDF
     */
    public function exportPdf($id)
    {
        try {
        $session = ChatSession::with(['member', 'admin', 'messages'])->findOrFail($id);

            // Check if session has required data
            if (!$session->member) {
                return response()->json([
                    'message' => 'Session member data is missing'
                ], 400);
            }

        $pdf = Pdf::loadView('chat.transcript-pdf', ['session' => $session]);
        
        $filename = "chat-transcript-{$session->id}-" . now()->format('Y-m-d') . ".pdf";
        
        return $pdf->download($filename);
        } catch (\Exception $e) {
            \Log::error('PDF Export Error', [
                'session_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Failed to generate PDF: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export chat transcript as CSV
     */
    public function exportCsv($id)
    {
        $session = ChatSession::with(['member', 'messages'])->findOrFail($id);

        $filename = "chat-transcript-{$session->id}-" . now()->format('Y-m-d') . ".csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($session) {
            $file = fopen('php://output', 'w');
            
            // Header
            fputcsv($file, ['Chat Session ID', $session->id]);
            fputcsv($file, ['Member', $session->member->full_name]);
            fputcsv($file, ['Email', $session->member->email]);
            fputcsv($file, ['Status', $session->status]);
            fputcsv($file, ['Created At', $session->created_at]);
            fputcsv($file, []);
            
            // Messages header
            fputcsv($file, ['Timestamp', 'Sender Type', 'Message']);
            
            // Messages
            foreach ($session->messages as $message) {
                fputcsv($file, [
                    $message->created_at,
                    $message->sender_type,
                    $message->message,
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Get chat statistics
     */
    public function statistics()
    {
        // Active chats exclude resolved and closed sessions (they go to history)
        // This matches the logic in the index() method
        $baseQuery = ChatSession::active()->whereNotIn('status', ['resolved', 'closed']);
        
        $stats = [
            'total_active' => (clone $baseQuery)->count(),
            'open' => (clone $baseQuery)->where('status', 'open')->count(),
            'resolved' => ChatSession::active()->where('status', 'resolved')->count(),
            'closed' => ChatSession::active()->where('status', 'closed')->count(),
            'escalated' => (clone $baseQuery)->where('status', 'escalated')->count(),
            'unread' => (clone $baseQuery)->where('unread_admin_count', '>', 0)->count(),
            'archived' => ChatSession::archived()->count(),
        ];

        return response()->json($stats);
    }

    /**
     * Get closed/archived chat sessions (separate from resolved history)
     */
    public function closed(Request $request)
    {
        // Show only closed (archived) chats
        $query = ChatSession::with(['member', 'admin', 'latestMessage'])
            ->where('status', 'closed');

        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('member', function ($q) use ($search) {
                $q->where('full_name', 'ILIKE', "%{$search}%")
                  ->orWhere('email', 'ILIKE', "%{$search}%");
            });
        }

        // Sort by archived_at
        $sortBy = $request->get('sort_by', 'archived_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        // Handle different sort fields
        if ($sortBy === 'duration') {
            // Sort by actual duration (archived_at - created_at)
            $query->orderByRaw(
                'EXTRACT(EPOCH FROM (archived_at - created_at)) ' . strtoupper($sortOrder)
            );
        } elseif ($sortBy === 'archived_at') {
            $query->orderBy('archived_at', $sortOrder);
        } elseif ($sortBy === 'created_at') {
            $query->orderBy('created_at', $sortOrder);
        } elseif ($sortBy === 'member_name') {
            // Sort by member full name using subquery to avoid join conflicts with eager loading
            $query->orderBy(
                DB::raw('(SELECT full_name FROM members WHERE members.id = chat_sessions.member_id)'),
                $sortOrder
            );
        } elseif ($sortBy === 'status') {
            $query->orderBy('status', $sortOrder);
        } else {
            $query->orderBy('archived_at', $sortOrder);
        }

        $perPage = $request->get('per_page', 15);
        $sessions = $query->paginate($perPage);

        return ChatSessionResource::collection($sessions);
    }
}
