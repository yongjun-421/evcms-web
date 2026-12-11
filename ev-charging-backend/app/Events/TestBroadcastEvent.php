<?php

namespace App\Events;

use App\Models\ChargingSession;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TestBroadcastEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $message;
    public int $timestamp;
    public ?ChargingSession $session;

    public function __construct($sessionOrMessage = 'Test broadcast working!')
    {
        // Support both ChargingSession object and string message
        if ($sessionOrMessage instanceof ChargingSession) {
            $this->session = $sessionOrMessage;
            $this->message = "Test broadcast for session #{$sessionOrMessage->id}";
        } else {
            $this->session = null;
            $this->message = $sessionOrMessage;
        }
        
        $this->timestamp = time();
    }

    public function broadcastOn(): array
    {
        // If session is provided, broadcast on that session's channel
        if ($this->session) {
            return [
                new Channel('charging-session.' . $this->session->id),
            ];
        }
        
        // Otherwise, broadcast on default test channel
        return [
            new Channel('charging-session.1'),
        ];
    }

    public function broadcastWith(): array
    {
        $data = [
            'message' => $this->message,
            'timestamp' => $this->timestamp,
            'time' => date('Y-m-d H:i:s', $this->timestamp),
        ];
        
        if ($this->session) {
            $data['session_id'] = $this->session->id;
            $data['session_status'] = $this->session->status;
        }
        
        return $data;
    }
}
