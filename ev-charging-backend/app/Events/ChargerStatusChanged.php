<?php

namespace App\Events;

use App\Models\Charger;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChargerStatusChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The charger instance.
     *
     * @var Charger
     */
    public Charger $charger;

    /**
     * The previous status.
     *
     * @var string|null
     */
    public ?string $previousStatus;

    /**
     * Create a new event instance.
     *
     * @param Charger $charger
     * @param string|null $previousStatus
     */
    public function __construct(Charger $charger, ?string $previousStatus = null)
    {
        $this->charger = $charger;
        $this->previousStatus = $previousStatus;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('chargers'),
        ];
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'charger_id' => $this->charger->id,
            'charge_point_id' => $this->charger->charge_point_id,
            'station_id' => $this->charger->station_id,
            'status' => $this->charger->status,
            'previous_status' => $this->previousStatus,
            'operational_status' => $this->charger->operational_status,
            'connector_type' => $this->charger->connector_type,
            'power_output' => $this->charger->power_output,
            'fee' => $this->charger->fee,
            'is_online' => $this->charger->isOnline(),
            'last_seen' => $this->charger->last_seen?->toIso8601String(),
            'station' => $this->charger->station ? [
                'id' => $this->charger->station->id,
                'name' => $this->charger->station->name,
                'address' => $this->charger->station->address,
                'latitude' => $this->charger->station->latitude,
                'longitude' => $this->charger->station->longitude,
            ] : null,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
