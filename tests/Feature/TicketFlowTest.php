<?php

use App\Events\QueueUpdated;
use App\Events\TicketCalled;
use App\Events\TicketCreatedEvent;
use App\Filament\Pages\TakeTickets;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('создаёт тикет на публичном сайте и вещает TicketCreatedEvent', function () {
    Event::fake();

    $service = App\Models\Service::factory()->create(['abbreviation' => 'AB']);

    $this->get(route('ticket-create', $service))->assertRedirect();

    $ticket = Ticket::sole();

    expect($ticket->number)->toBe('AB1')
        ->and($ticket->status)->toBe(Ticket::STATUS_WAITING)
        ->and($ticket->operator_id)->toBeNull()
        ->and($ticket->key)->toHaveLength(20);

    Event::assertDispatched(
        TicketCreatedEvent::class,
        fn (TicketCreatedEvent $event) => $event->ticket->is($ticket),
    );
});

it('оператор вызывает первый тикет своей услуги: статус, исполнитель и broadcast-события', function () {
    Event::fake();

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
        ->and($ticket->status)->toBe(Ticket::STATUS_IN_PROGRESS)
        ->and($ticket->isCalled())->toBeTrue();

    // Тикет чужой услуги не должен трогаться.
    expect($foreignTicket->fresh()->status)->toBe(Ticket::STATUS_WAITING)
        ->and($foreignTicket->fresh()->operator_id)->toBeNull();

    Event::assertDispatched(
        TicketCalled::class,
        fn (TicketCalled $event) => $event->ticket->is($ticket),
    );
    Event::assertDispatched(
        QueueUpdated::class,
        fn (QueueUpdated $event) => $event->serviceId === $service->id && $event->calledTicket !== null,
    );
});

it('архивация тикета убирает его из очереди ожидания', function () {
    $service = App\Models\Service::factory()->create();
    $operator = operator([$service->id]);

    $called = Ticket::factory()->inProgress($operator)->create(['service_id' => $service->id]);
    $waiting = Ticket::factory()->create(['service_id' => $service->id]);

    // Смена статуса: вызванный тикет закрывается в архив.
    $called->update(['status' => Ticket::STATUS_ARCHIVED]);

    expect($called->fresh()->status)->toBe(Ticket::STATUS_ARCHIVED);

    $this->actingAs($operator);

    Livewire::test(TakeTickets::class)
        ->call('recordUpdated')
        ->assertSet('tickets.0.id', $waiting->id);

    // Заархивированный тикет больше не висит в очереди.
    Livewire::test(TakeTickets::class)
        ->call('recordUpdated')
        ->assertDontSee($called->number);
});

it('не назначает тикет, когда очередь пуста', function () {
    $service = App\Models\Service::factory()->create();
    $operator = operator([$service->id]);

    $this->actingAs($operator);

    Livewire::test(TakeTickets::class)->call('getTicket');

    expect(Ticket::count())->toBe(0);
});