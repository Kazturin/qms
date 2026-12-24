<?php

namespace App\Events;

use App\Models\Ticket;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TicketCreatedEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public Ticket $ticket;

    public function __construct(Ticket $ticket)
    {
        $this->ticket = $ticket;
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('private.ticket.created');
    }

    /**
     * Короткое имя события на проводе (иначе — FQCN класса).
     */
    public function broadcastAs(): string
    {
        return 'ticket.created';
    }
}