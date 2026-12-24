<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class QueueUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param int        $serviceId    Id услуги, очередь которой изменилась.
     * @param array|null $calledTicket Данные вызванного талона (только при вызове).
     */
    public function __construct(
        public int $serviceId,
        public ?array $calledTicket = null
    ) {}

    /**
     * Транслируем в очередь конкретной услуги (страница талона)
     * и в общий канал табло (публичный экран).
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('queue.' . $this->serviceId),
            new Channel('ticket.display'),
        ];
    }

    /**
     * Короткое имя события на проводе.
     * Без broadcastAs имя на проводе — FQCN класса (App\Events\QueueUpdated),
     * и фронтенд-листнеры по короткому имени его не получают.
     */
    public function broadcastAs(): string
    {
        return 'queue.updated';
    }

    public function broadcastWith(): array
    {
        return ['ticket' => $this->calledTicket];
    }
}