<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public API Routes
|--------------------------------------------------------------------------
|
| These routes are accessible without authentication.
| Used for webhooks and external integrations.
|
*/

// Test endpoint to list charging sessions (for Reverb testing only)
// TODO: Remove this in production or add proper authentication
Route::get('/test/charging-sessions', function () {
    $sessions = \App\Models\ChargingSession::select('id', 'member_id', 'charger_id', 'status', 'start_time', 'end_time')
        ->orderBy('id', 'desc')
        ->limit(20)
        ->get();
    
    return response()->json([
        'success' => true,
        'data' => $sessions
    ]);
});

// Test endpoint to trigger broadcast events (for Reverb testing only)
// TODO: Remove this in production or add proper authentication
Route::get('/test/broadcast-session', function (Illuminate\Http\Request $request) {
    $sessionId = $request->query('session_id');
    
    if (!$sessionId) {
        return response()->json([
            'success' => false,
            'error' => 'Missing session_id parameter'
        ], 400);
    }
    
    $session = \App\Models\ChargingSession::find($sessionId);
    
    if (!$session) {
        return response()->json([
            'success' => false,
            'error' => 'Session not found',
            'message' => "No charging session found with ID: {$sessionId}"
        ], 404);
    }
    
    // Dispatch test events
    $eventsDispatched = [];
    
    try {
        // Check if TestBroadcastEvent exists
        if (class_exists('App\Events\TestBroadcastEvent')) {
            event(new \App\Events\TestBroadcastEvent($session));
            $eventsDispatched[] = 'TestBroadcastEvent';
        }
        
        // Dispatch ChargingStartedEvent if it exists
        if (class_exists('App\Events\ChargingStartedEvent')) {
            event(new \App\Events\ChargingStartedEvent($session));
            $eventsDispatched[] = 'ChargingStartedEvent';
        }
        
        // Dispatch ChargingProgressEvent if it exists
        if (class_exists('App\Events\ChargingProgressEvent')) {
            event(new \App\Events\ChargingProgressEvent($session));
            $eventsDispatched[] = 'ChargingProgressEvent';
        }
        
        return response()->json([
            'success' => true,
            'message' => 'Test events dispatched successfully',
            'session_id' => $sessionId,
            'events_dispatched' => $eventsDispatched
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => 'Failed to dispatch events',
            'message' => $e->getMessage()
        ], 500);
    }
});

// Socket server webhook to save chat messages
Route::post('/webhook/chat/{id}/message', [\App\Http\Controllers\Api\Admin\ChatController::class, 'storeMessage'])
    ->name('webhook.chat.store-message');

// Socket server webhook to create new chat session
Route::post('/webhook/chat/create-session', [\App\Http\Controllers\Api\Admin\ChatController::class, 'createSession'])
    ->name('webhook.chat.create-session');

// Socket server webhook to update chat status (for auto-resolve)
Route::put('/webhook/chat/{id}/status', [\App\Http\Controllers\Api\Admin\ChatController::class, 'webhookUpdateStatus'])
    ->name('webhook.chat.update-status');

// Socket server webhook to archive chat session
Route::post('/webhook/chat/{id}/archive', [\App\Http\Controllers\Api\Admin\ChatController::class, 'webhookArchive'])
    ->name('webhook.chat.archive');