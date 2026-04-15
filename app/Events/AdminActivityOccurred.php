<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcast event: pushes a new activity item into the
 * "Activité récente" feed on the admin dashboard in real-time.
 *
 * Broadcasts on the public channel `admin-dashboard`.
 */
class AdminActivityOccurred implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /** @var array Single activity item payload. */
    public array $activity;

    public function __construct(array $activity)
    {
        $this->activity = $activity;
    }

    public function broadcastOn(): array
    {
        return [new Channel('admin-dashboard')];
    }

    public function broadcastAs(): string
    {
        return 'activity.occurred';
    }
}
