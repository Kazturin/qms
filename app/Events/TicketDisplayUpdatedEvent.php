<?php
namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class TicketDisplayUpdatedEvent implements ShouldBroadcastNow
{
    public function __construct(public array $ticketData) {}

    public function broadcastOn(): Channel
    {
        return new Channel('ticket.display');
    }

    public function broadcastAs(): string
    {
        return 'updated';
    }

    public function broadcastWith(): array
    {
        return ['ticket' => $this->ticketData];
    }
}
