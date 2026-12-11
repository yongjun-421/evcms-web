<?php

namespace App\Events;

use App\Models\Member;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChargingInterruptedEvent
{
    use Dispatchable, SerializesModels;

    /**
     * The member whose charging session was interrupted.
     *
     * @var Member
     */
    public Member $member;

    /**
     * The charging session data.
     *
     * @var array
     */
    public array $sessionData;

    /**
     * The reason for the interruption.
     *
     * @var string
     */
    public string $reason;

    /**
     * Create a new event instance.
     *
     * @param Member $member
     * @param array $sessionData
     * @param string $reason
     */
    public function __construct(Member $member, array $sessionData, string $reason)
    {
        $this->member = $member;
        $this->sessionData = $sessionData;
        $this->reason = $reason;
    }
}
