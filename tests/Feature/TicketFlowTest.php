<?php

use App\Enums\TicketStatusEnum;
use App\Events\QueueUpdated;
use App\Events\TicketCalled;
use App\Events\TicketCreatedEvent;
use App\Filament\Pages\TakeTickets;
use App\Models\Ticket;
use App\Services\QueueManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('создаёт тикет на публичном сайте и вещает TicketCreatedEvent', function () {
    Event::fake();

    $service = App\Models\Service::factory()->create(['abbreviation' => 'AB']);

    submitTicket($this, $service)->assertRedirect();

    $ticket = Ticket::sole();

    expect($ticket->number)->toBe('AB1')
        ->and($ticket->status)->toBe(TicketStatusEnum::STATUS_WAITING)
        ->and($ticket->operator_id)->toBeNull()
        ->and($ticket->called_at)->toBeNull()
        ->and($ticket->key)->toHaveLength(20);

    Event::assertDispatched(
        TicketCreatedEvent::class,
        fn (TicketCreatedEvent $event) => $event->ticket->is($ticket),
    );
});

it('оператор вызывает первый тикет своей услуги: статус, исполнитель и broadcast-события', function () {
    Event::fake();
    $this->freezeTime();

    $service = App\Models\Service::factory()->create();
    $foreignService = App\Models\Service::factory()->create();

    $ticket = Ticket::factory()->create(['service_id' => $service->id]);
    $foreignTicket = Ticket::factory()->create(['service_id' => $foreignService->id]);

    $operator = operator([$service->id]);

    $this->actingAs($operator);

    Livewire::test(TakeTickets::class)
        ->call('getTicket')
        ->assertSet('invitation', true)
        ->assertSet('ticket.id', $ticket->id);

    $ticket->refresh();

    expect($ticket->operator_id)->toBe($operator->id)
        ->and($ticket->status)->toBe(TicketStatusEnum::STATUS_IN_PROGRESS)
        ->and($ticket->called_at->format('Y-m-d H:i:s.u'))->toBe(now()->format('Y-m-d H:i:s.u'))
        ->and($ticket->isCalled())->toBeTrue();

    // Тикет чужой услуги не должен трогаться.
    expect($foreignTicket->fresh()->status)->toBe(TicketStatusEnum::STATUS_WAITING)
        ->and($foreignTicket->fresh()->operator_id)->toBeNull()
        ->and($foreignTicket->fresh()->called_at)->toBeNull();

    Event::assertDispatched(
        TicketCalled::class,
        fn (TicketCalled $event) => $event->ticket->is($ticket),
    );
    Event::assertDispatched(
        QueueUpdated::class,
        fn (QueueUpdated $event) => $event->serviceId === $service->id && $event->calledTicket !== null,
    );
});

it('оператор завершает текущий тикет, сохраняет историю и может вызвать следующий', function () {
    Event::fake([QueueUpdated::class]);
    $service = App\Models\Service::factory()->create();
    $operator = operator([$service->id]);

    $called = Ticket::factory()->inProgress($operator)->create(['service_id' => $service->id]);
    $waiting = Ticket::factory()->create(['service_id' => $service->id]);

    $this->actingAs($operator);

    Livewire::test(TakeTickets::class)
        ->assertSet('ticket.id', $called->id)
        ->assertSet('invitation', true)
        ->call('getTicket')
        ->assertSet('ticket.id', $called->id)
        ->call('closeTicket')
        ->assertSet('ticket', null)
        ->assertSet('invitation', false)
        ->assertSet('ticketsCount', 1)
        ->assertSet('tickets.0.id', $waiting->id)
        ->assertDontSee($called->number);

    expect($called->fresh()->status)->toBe(TicketStatusEnum::STATUS_COMPLETED)
        ->and($waiting->fresh()->status)->toBe(TicketStatusEnum::STATUS_WAITING)
        ->and(array_column(app(QueueManager::class)->recentCallsForDisplay(), 'id'))->toBe([$called->id]);

    Event::assertDispatched(QueueUpdated::class,
        fn (QueueUpdated $event) => $event->serviceId === $service->id && $event->calledTicket === null);

    Livewire::test(TakeTickets::class)
        ->call('getTicket')
        ->assertSet('ticket.id', $waiting->id);
});

it('не назначает тикет, когда очередь пуста', function () {
    $service = App\Models\Service::factory()->create();
    $operator = operator([$service->id]);

    $this->actingAs($operator);

    Livewire::test(TakeTickets::class)->call('getTicket');

    expect(Ticket::count())->toBe(0);
});
