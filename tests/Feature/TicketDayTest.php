<?php

use App\Enums\TicketStatusEnum as Status;
use App\Events\QueueUpdated;
use App\Filament\Widgets\ServicesStat;
use App\Livewire\TicketDisplay;
use App\Models\Service;
use App\Models\Ticket;
use App\Services\QueueManager;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('закрывает только незавершённые талоны предыдущих дней в местную полночь', function () {
    config(['tickets.timezone' => 'Asia/Almaty']);
    $midnight = Carbon::parse('2026-12-26 19:00:00', 'UTC');
    $this->travelTo($midnight->copy()->subSecond());

    $service = Service::factory()->create();
    $operator = operator([$service->id]);
    $waiting = Ticket::factory()->create(['service_id' => $service->id]);
    $called = Ticket::factory()->inProgress($operator)->create(['service_id' => $service->id]);
    $completed = Ticket::factory()->completed()->create(['service_id' => $service->id]);
    $cancelled = Ticket::factory()->create(['service_id' => $service->id, 'status' => Status::STATUS_CANCELLED]);
    $expired = Ticket::factory()->create(['service_id' => $service->id, 'status' => Status::STATUS_EXPIRED]);
    $visitor = Livewire::test(TicketDisplay::class, ['ticket' => $waiting]);

    $this->travelTo($midnight);
    $new = Ticket::factory()->create(['service_id' => $service->id]);

    Event::fake([QueueUpdated::class]);
    $queue = app(QueueManager::class);

    // Даже если ночной запуск задержался, вчерашние талоны уже нельзя вызвать.
    expect($queue->waitingTickets([$service->id])->modelKeys())->toBe([$new->id])
        ->and($queue->currentForOperator($operator->id))->toBeNull()
        ->and($queue->recentCallsForDisplay())->toBe([]);

    $this->artisan('tickets:close-day')->expectsOutput('Просрочено талонов: 2')->assertSuccessful();

    expect($waiting->fresh()->status)->toBe(Status::STATUS_EXPIRED)
        ->and($called->fresh()->status)->toBe(Status::STATUS_EXPIRED)
        ->and($called->fresh()->operator_id)->toBe($operator->id)
        ->and($completed->fresh()->status)->toBe(Status::STATUS_COMPLETED)
        ->and($cancelled->fresh()->status)->toBe(Status::STATUS_CANCELLED)
        ->and($expired->fresh()->status)->toBe(Status::STATUS_EXPIRED)
        ->and($new->fresh()->status)->toBe(Status::STATUS_WAITING);

    $visitor->dispatch('tickets-updated')
        ->assertSee('Талонның мерзімі аяқталды.');

    $this->get(route('ticket', $waiting->key))->assertOk();
    $this->artisan('tickets:close-day')->expectsOutput('Просрочено талонов: 0')->assertSuccessful();
    Event::assertDispatchedTimes(QueueUpdated::class, 1);
    Event::assertDispatched(QueueUpdated::class, fn ($event) => $event->serviceId === $service->id && $event->calledTicket === null);
});

it('позволяет завершить талон только назначенному оператору и не меняет конечные статусы', function () {
    Event::fake([QueueUpdated::class]);
    $operator = operator();
    $other = operator();
    $ticket = Ticket::factory()->inProgress($operator)->create();
    $queue = app(QueueManager::class);

    expect($queue->complete($ticket, $other->id))->toBeFalse()
        ->and($ticket->fresh()->status)->toBe(Status::STATUS_IN_PROGRESS)
        ->and($queue->complete($ticket, $operator->id))->toBeTrue()
        ->and($queue->complete($ticket, $operator->id))->toBeFalse();

    app(TicketService::class)->cancel($ticket);

    expect($ticket->fresh()->status)->toBe(Status::STATUS_COMPLETED);
    Event::assertDispatchedTimes(QueueUpdated::class, 1);
    $this->get(route('ticket', $ticket->key))->assertOk()->assertSee('Қызмет көрсету аяқталды.');
});

it('отменяет ожидающий талон и корректно показывает его конечный статус', function () {
    Event::fake([QueueUpdated::class]);
    $ticket = Ticket::factory()->create();

    Livewire::test(TicketDisplay::class, ['ticket' => $ticket])
        ->call('cancelTicket')
        ->assertSee('Талоннан бас тартылды.');

    expect($ticket->fresh()->status)->toBe(Status::STATUS_CANCELLED);
    Event::assertDispatchedTimes(QueueUpdated::class, 1);
});

it('учитывает в статистике только завершённые талоны текущего рабочего дня', function () {
    $service = Service::factory()->create();
    Ticket::factory()->completed()->create(['service_id' => $service->id]);
    Ticket::factory()->inProgress()->create(['service_id' => $service->id]);
    Ticket::factory()->create(['service_id' => $service->id, 'status' => Status::STATUS_EXPIRED]);
    Ticket::factory()->completed()->create(['service_id' => $service->id, 'created_at' => Ticket::startOfWorkday()->subDay()]);

    $widget = new class extends ServicesStat {
        public function getData(): array
        {
            return parent::getData();
        }
    };

    $data = $widget->getData();

    expect($data['labels']->all())->toBe([$service->abbreviation])
        ->and($data['datasets'][0]['data']->all())->toBe([1]);
});
