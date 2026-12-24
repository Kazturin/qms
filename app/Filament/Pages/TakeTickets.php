<?php

namespace App\Filament\Pages;

use App\Events\QueueUpdated;
use App\Events\TicketCalled;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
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
        $this->allowServicesIds = Auth::user()->services->pluck('id')->toArray();
        $this->updateWaitingList();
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
            } else {
                // Назначаем оператора и меняем статус.
                $ticket->operator_id = Auth::user()->id;
                $ticket->status = Ticket::STATUS_IN_PROGRESS;
                $ticket->save();

                // Уведомляем владельца талона и обновляем очереди.
                event(new TicketCalled($ticket));

                QueueUpdated::dispatch($ticket->service_id, [
                    'number' => $ticket->number,
                    'operator' => [
                        'number' => $ticket->operator->number,
                    ],
                ]);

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
    }

    public function recordUpdated()
    {
        $this->updateWaitingList();
    }

    protected function updateWaitingList(): void
    {
        $this->tickets = Ticket::waitingForOperator($this->allowServicesIds)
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
