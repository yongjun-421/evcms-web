<?php

namespace App\Events;

use App\Models\ChargingSession;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChargingCompleteEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The charging session instance.
     *
     * @var ChargingSession
     */
    public ChargingSession $session;

    /**
     * Create a new event instance.
     *
     * @param ChargingSession $session
     */
    public function __construct(ChargingSession $session)
    {
        $this->session = $session;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        // TEMPORARY: Using public channels for testing (no auth required)
        // TODO: Change back to PrivateChannel for production
        $channels = [
            new Channel('charging-session.' . $this->session->id),
        ];

        // Add user channel if member exists
        if ($this->session->member_id) {
            $channels[] = new Channel('user.' . $this->session->member_id);
        }

        return $channels;
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'session_id' => $this->session->id,
            'transaction_id' => $this->session->transaction_id,
            'charger_id' => $this->session->charger_id,
            'member_id' => $this->session->member_id,
            'evse_id' => $this->session->evse_id,
            'connector_id' => $this->session->connector_id,
            'start_time' => $this->session->start_time?->toIso8601String(),
            'end_time' => $this->session->end_time?->toIso8601String(),
            'status' => $this->session->status,
            'energy_consumed' => $this->session->energy_consumed,
            'charging_percentage' => $this->session->charging_percentage,
            'cost' => $this->session->cost,
            'duration_minutes' => $this->session->start_time && $this->session->end_time 
                ? $this->session->start_time->diffInMinutes($this->session->end_time) 
                : null,
            'charger' => $this->session->charger ? [
                'id' => $this->session->charger->id,
                'charge_point_id' => $this->session->charger->charge_point_id,
                'connector_type' => $this->session->charger->connector_type,
                'power_output' => $this->session->charger->power_output,
                'status' => $this->session->charger->status,
                'station_id' => $this->session->charger->station_id,
            ] : null,
            'station' => $this->session->charger?->station ? [
                'id' => $this->session->charger->station->id,
                'name' => $this->session->charger->station->name,
                'address' => $this->session->charger->station->address,
            ] : null,
        ];
    }
}
