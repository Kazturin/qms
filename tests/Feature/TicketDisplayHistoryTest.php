<?php

use App\Enums\TicketStatusEnum;
use App\Events\QueueUpdated;
use App\Events\TicketCalled;
use App\Livewire\TicketsDisplay;
use App\Models\Service;
use App\Models\Ticket;
use App\Services\QueueManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('табло сортирует талоны по фактическому времени вызова и сохраняет порядок после завершения', function () {
    Event::fake([QueueUpdated::class, TicketCalled::class]);
    config(['tickets.timezone' => 'Asia/Almaty']);
    $time = Carbon::parse('2026-12-26 12:00:00.100000', 'UTC');
    $this->travelTo($time);

    $serviceA = Service::factory()->create();
    $serviceB = Service::factory()->create();
    $first = Ticket::factory()->create(['service_id' => $serviceA->id]);
    $second = Ticket::factory()->create(['service_id' => $serviceB->id]);
    $operatorA = operator([$serviceA->id]);
    $operatorB = operator([$serviceB->id]);
    $queue = app(QueueManager::class);

    $queue->callNext([$serviceB->id], $operatorB->id);
    $this->travelTo($time->copy()->addMicroseconds(500000));
    $queue->callNext([$serviceA->id], $operatorA->id);

    expect($second->fresh()->called_at->format('s.u'))->toBe('00.100000')
        ->and($first->fresh()->called_at->format('s.u'))->toBe('00.600000');

    $display = Livewire::test(TicketsDisplay::class)
        ->assertSet('tickets.0.id', $first->id)
        ->assertSet('tickets.1.id', $second->id);

    $this->travelTo($time->copy()->addMinutes(5));
    expect($queue->complete($first, $operatorA->id))->toBeTrue();
    $this->travelTo($time->copy()->addMinutes(6));
    expect($queue->complete($second, $operatorB->id))->toBeTrue();

    $display->dispatch('record-updated')
        ->assertSet('tickets.0.id', $first->id)
        ->assertSet('tickets.1.id', $second->id)
        ->assertSee($first->number)
        ->assertSee($second->number);

    expect($second->fresh()->called_at->format('s.u'))->toBe('00.100000')
        ->and($first->fresh()->status)->toBe(TicketStatusEnum::STATUS_COMPLETED);

    // Порядок сохраняется после перезагрузки табло, даже когда талонов в работе больше нет.
    Livewire::test(TicketsDisplay::class)
        ->assertSet('tickets.0.id', $first->id)
        ->assertSet('tickets.1.id', $second->id);

    $this->travelTo(Carbon::parse('2026-12-26 19:00:00', 'UTC'));
    $display->call('recordUpdated')->assertSet('tickets', []);
});

it('табло ограничивает историю последними одиннадцатью вызовами текущего дня', function () {
    config(['tickets.timezone' => 'Asia/Almaty']);
    $now = Carbon::parse('2026-12-26 12:00:00', 'UTC');
    $this->travelTo($now);

    $tickets = Ticket::factory()->completed()->count(12)->sequence(
        fn ($sequence) => [
            'created_at' => $now->copy()->subMinutes(15),
            'called_at' => $now->copy()->subMinutes(12 - $sequence->index),
        ],
    )->create();

    Ticket::factory()->create();
    Ticket::factory()->completed()->create(['called_at' => $now->copy()->subDay(), 'created_at' => $now->copy()->subDay()]);

    $history = app(QueueManager::class)->recentCallsForDisplay();

    expect($history)->toHaveCount(11)
        ->and(array_column($history, 'id'))->toBe($tickets->reverse()->take(11)->pluck('id')->all());
});
