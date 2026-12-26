<?php

namespace App\Livewire;

use App\Models\Ticket;
use App\Notifications\PrepareForCallNotification;
use App\Notifications\TicketCalledNotification;
use App\Services\TicketService;
use Livewire\Component;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;

class TicketDisplay extends Component
{
    public Ticket|null $ticket = null;

    public bool $isConnected = true;

    public ?string $ticket_key = null;

    private ?TicketService $ticketService = null;

    // Livewire создаёт компонент через new, а не через контейнер,
    // поэтому сервис разрешаем лениво (private-свойства не сериализуются).
    private function tickets(): TicketService
    {
        return $this->ticketService ??= app(TicketService::class);
    }

    public function mount(Ticket $ticket)
    {
        $this->ticket = $ticket;
        $this->ticket_key = $ticket->key;
    }

    #[Computed(persist: true)]
    public function peopleAhead()
    {
        if (!$this->ticket) {
            return 0;
        }

        return $this->tickets()->peopleAhead($this->ticket);
    }

    // Отмена талона без перезагрузки страницы
    public function cancelTicket()
    {
        if ($this->ticket) {
            $this->tickets()->cancel($this->ticket);
            $this->refreshPeopleAhead();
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
        $this->refreshPeopleAhead();
    }

    #[On('connection-lost')]
    public function markAsDisconnected()
    {
        $this->isConnected = false;
    }

    #[On('ticket-called')]
    public function handleTicketCalled()
    {
        $this->ticket->refresh();

        if ($this->ticket->isCalled()) {
            $this->ticket->notify(new TicketCalledNotification($this->ticket));
            $this->ticket->pushSubscriptions()->delete();
        }
    }

    #[On('tickets-updated')]
    public function refreshPeopleAhead()
    {
        $previous = $this->peopleAhead;
        $this->ticket->refresh();
        unset($this->peopleAhead);

        if ($this->ticket->isWaiting() && $previous > 1 && $this->peopleAhead === 1) {
            $this->ticket->notify(new PrepareForCallNotification($this->ticket));
        }
    }
}
