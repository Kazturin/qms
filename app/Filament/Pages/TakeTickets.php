<?php

namespace App\Filament\Pages;

use App\Models\Ticket;
use App\Models\User;
use App\Services\QueueManager;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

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

    private ?QueueManager $queueManager = null;

    // Livewire создаёт компонент через new, а не через контейнер,
    // поэтому сервис разрешаем лениво (private-свойства не сериализуются).
    private function queue(): QueueManager
    {
        return $this->queueManager ??= app(QueueManager::class);
    }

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
        $this->ticketsCount = $this->queue()->countServedToday(Auth::user()->id);
    }

    public function getTicket()
    {
        $ticket = $this->queue()->callNext($this->allowServicesIds, Auth::user()->id);

        if (!$ticket) {
            Notification::make()
                ->title('Кезек бос')
                ->success()
                ->send();

            return;
        }

        $this->ticket = $ticket;
        $this->ticketsCount++;
        $this->invitation = true;

        // Обновляем список тикетов в очереди
        $this->recordUpdated();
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
        $this->tickets = $this->queue()->waitingTickets($this->allowServicesIds);
    }

    public function getFirstTicket()
    {
        return $this->queue()->firstWaiting($this->allowServicesIds);
    }
}
