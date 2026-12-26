<?php

namespace App\Livewire;

use App\Services\QueueManager;
use Livewire\Component;

class TicketsDisplay extends Component
{
    public $tickets = null;

    public $connection = false;

    private ?QueueManager $queueManager = null;

    // Livewire создаёт компонент через new, а не через контейнер,
    // поэтому сервис разрешаем лениво (private-свойства не сериализуются).
    private function queue(): QueueManager
    {
        return $this->queueManager ??= app(QueueManager::class);
    }

    protected $listeners = [
        'record-updated' => 'recordUpdated',
        'connected',
        'disconnected',
        'refreshComponent' => '$refresh'
    ];

    public function mount(){
        $this->tickets = $this->getTickets();
    }

    public function render()
    {
        return view('livewire.tickets-display');
    }

    public function recordUpdated(){
        $this->tickets = $this->getTickets();
    }

    public function getTickets(){
        return $this->queue()->recentCallsForDisplay();
    }

    public function connected(){
        $this->connection = true;
        $this->recordUpdated();
    }

    public function disconnected(){
        $this->connection = false;
    }
}
