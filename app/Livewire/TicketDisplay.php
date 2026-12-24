<?php

namespace App\Livewire;

use App\Events\QueueUpdated;
use App\Models\Ticket;
use App\Notifications\PrepareForCallNotification;
use App\Notifications\TicketCalledNotification;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;

class TicketDisplay extends Component
{
    public Ticket|null $ticket = null;

    public bool $isConnected = true;

    public ?string $ticket_key = null;

    public function mount(Ticket $ticket)
    {
        $this->ticket = $ticket;
        $this->ticket_key = $ticket->key;
    }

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

    // Отмена талона без перезагрузки страницы
    public function cancelTicket()
    {
        if ($this->ticket) {
            $this->ticket->status = Ticket::STATUS_DELETED;
            $this->ticket->save();

            QueueUpdated::dispatch($this->ticket->service_id);

            $this->ticket = null;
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
        if (((int) $this->peopleAhead - 1) === 1) {
            $this->ticket->notify(new PrepareForCallNotification($this->ticket));
        }

        unset($this->peopleAhead);
    }
}