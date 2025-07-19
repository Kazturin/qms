<?php

namespace App\Livewire;

use App\Events\QueueUpdated;
use App\Models\PushSubscription;
use App\Models\Ticket;
use App\Notifications\TicketCalledNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;
use Livewire\Component;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;

class TicketDisplay extends Component
{
    public Ticket|null $ticket = null;

    public bool $isConnected = true;
    public $count = 0;
    public ?string $ticket_key = null; 

    // protected $listeners = ['disconnectedd'];

    public function mount(Ticket $ticket)
    {
        $this->ticket = $ticket;
        $this->ticket_key = $ticket->key;
    }

    // Используем вычисляемое свойство с кешированием
    // Этот код будет выполнен только один раз, а затем только при изменении зависимостей.
    #[Computed(persist: true)]
    public function peopleAhead()
    {
        if (!$this->ticket || !$this->ticket->isWaiting()) {
            return 0;
        }

        return Ticket::where('service_id', $this->ticket->service_id)
            ->where('status', Ticket::STATUS_WAITING)
            ->where('number', '<', $this->ticket->number)
            ->whereDate('created_at', Carbon::today())
            ->count();
    }


    // Действие для отмены талона без перезагрузки страницы
    public function cancelTicket()
    {
        if ($this->ticket) {
            $this->ticket->status = Ticket::STATUS_DELETED;
            $this->ticket->save();
            // $this->ticket->delete(); // или так
            QueueUpdated::dispatch($this->ticket->service_id);
            $this->ticket = null; // Очищаем талон на странице
        }
    }

    public function render()
    {
        return view('livewire.ticket-display');
    }

    #[On('connection-restored')]
public function markAsConnected()
{
    $this->isConnected = true;
}

#[On('connection-lost')]
public function markAsDisconnected()
{
    $this->isConnected = false;
}

 #[On('ticket-called')]
public function handleTicketCalled()
{
   
    $this->ticket->notify(new TicketCalledNotification($this->ticket));
    $this->ticket->pushSubscriptions()->delete();

     $this->ticket->refresh();
}

       #[On('tickets-updated')]
     public function refreshPeopleAhead()
    {
        unset($this->peopleAhead);
    }
    // public function sendNotification()
    // {

    //     $this->dispatch('show-notification', [
    //         'title' => 'Электронды кезек',
    //         'body' => 'Сіздің кезегіңіз келді! Сізді №' . $this->ticket->operator->number . ' үстелге шақырады.',
    //     ]);
    // }
}
