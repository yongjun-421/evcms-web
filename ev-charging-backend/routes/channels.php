<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

// User private channel - user can only listen to their own channel
Broadcast::channel('user.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});

// Charging session private channel - user can listen if they own the session
Broadcast::channel('charging-session.{sessionId}', function ($user, $sessionId) {
    $session = \App\Models\ChargingSession::find($sessionId);
    return $session && (int) $session->member_id === (int) $user->id;
});
