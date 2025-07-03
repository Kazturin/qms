<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class QueueUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Создаем новый экземпляр события.
     * Используем constructor property promotion для краткости.
     */
    public function __construct(
        public int $service_id
    ) {}

    /**
     * Получаем каналы, по которым будет транслироваться событие.
     * Мы транслируем в приватный канал, уникальный для каждой услуги.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('queue.' . $this->service_id),
        ];
    }
}
