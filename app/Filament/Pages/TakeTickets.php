<?php

namespace App\Filament\Pages;

use App\Events\QueueUpdated;
use App\Events\TicketCalled;
use App\Events\TicketDisplayUpdatedEvent;
use App\Events\TicketUpdatedEvent;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TakeTickets extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'filament.pages.take-tickets';

    public Ticket|null $ticket = null;

    public $tickets;

    public $ticketsCount = 0;

    public static function getNavigationLabel(): string
    {
        return __('Acceptance of coupons');
    }

    public $allowServicesIds = [];

    public bool $invitation = false;



    protected $listeners = ['record-updated' => 'recordUpdated'];
    //  public bool $testBool;

    public static function shouldRegisterNavigation(): bool
    {
        $user = User::find(Auth::user()->id);
        if ($user && $user->hasRole('Operator')) {
            return true;
        };
        return false;
    }


    public function getHeading(): string
    {
        return __('Acceptance of coupons');
    }

    public function mount()
    {
        //     $this->testBool = in_array(auth()->user()->id,[5,2]);
        $this->allowServicesIds = Auth::user()->services->pluck('id');
        $this->tickets = Ticket::with('service')
            ->whereIn('service_id', $this->allowServicesIds)
            ->where('status', Ticket::STATUS_WAITING)
            ->whereDate('created_at', Carbon::today())
            ->orderBy('id')
            ->limit(20)
            ->get();
        $this->ticketsCount = Ticket::where('operator_id', Auth::user()->id)->whereDate('created_at', Carbon::today())->count();
    }

    public function getTicket()
    {

        DB::transaction(function () {
            // Найти и заблокировать первый доступный тикет для обновления
            $ticket = Ticket::with('service')
                ->whereIn('service_id', $this->allowServicesIds)
                ->where('status', Ticket::STATUS_WAITING)
                ->whereDate('created_at', Carbon::today())
                ->orderBy('id')
                ->lockForUpdate() // Блокируем строку на время транзакции
                ->first();

            if (!$ticket) {
                Notification::make()
            ->title('Кезек бос')
            ->success()
            ->send();
            }
            else{
                // Назначаем оператора и меняем статус.
            // Логику из boot() переносим сюда.
            $ticket->operator_id = Auth::user()->id;
            $ticket->status = Ticket::STATUS_IN_PROGRESS;
            $ticket->save();

            // Отправляем событие и обновляем UI
            // TicketUpdatedEvent::dispatch($ticket);

            TicketCalled::dispatch($ticket);
            //   event(new TicketCalled(ticket: $ticket));
            event(new TicketDisplayUpdatedEvent([
                'number' => $ticket->number,
                'operator' => [
                    'number' => $ticket->operator->number,
                ],
            ]));

            QueueUpdated::dispatch($ticket->service_id);

            $this->ticket = $ticket;
            $this->ticketsCount++;
            $this->invitation = true;

            // Обновляем список тикетов в очереди
            $this->recordUpdated();
            }

            
        }, 3);
    }

    public function closeTicket()
    {
        $this->ticket = null;
        $this->invitation = false;
        // $this->emit('refreshComponent');
        //   $this->tickets = Ticket::whereIn('service_id',$this->allowServicesIds)->where('status',Ticket::STATUS_WAITING)->orderBy('id')->get();
    }

    public function recordUpdated()
    {
        $this->tickets = Ticket::with('service')
            ->whereIn('service_id', $this->allowServicesIds)
            ->where('status', Ticket::STATUS_WAITING)
            ->whereDate('created_at', Carbon::today())
            ->orderBy('id')
            ->limit(20)
            ->get();
    }

    public function getFirstTicket()
    {
        return Ticket::with('service')
            ->whereIn('service_id', $this->allowServicesIds)
            ->where('status', Ticket::STATUS_WAITING)
            ->whereDate('created_at', Carbon::today())
            ->orderBy('id')
            ->first();
    }
}
