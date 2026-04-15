<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcast event: refreshes the "Événements & Espaces récents" table
 * on the admin dashboard in real-time.
 *
 * Fired whenever an event or a space is created/updated.
 * Broadcasts on the public channel `admin-dashboard`.
 */
class AdminDashboardUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /** @var array The fresh recent items list (events + spaces merged). */
    public array $recentItems;

    public function __construct(array $recentItems)
    {
        $this->recentItems = $recentItems;
    }

    public function broadcastOn(): array
    {
        return [new Channel('admin-dashboard')];
    }

    public function broadcastAs(): string
    {
        return 'dashboard.updated';
    }
}
