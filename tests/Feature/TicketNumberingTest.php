<?php

use App\Models\Service;
use App\Models\ServiceCounter;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('нумерует тикеты в пределах услуги, начиная с 1', function () {
    $service = Service::factory()->create(['abbreviation' => 'AB']);

    submitTicket($this, $service);
    submitTicket($this, $service);
    submitTicket($this, $service);

    expect(Ticket::orderBy('id')->pluck('number')->all())
        ->toBe(['AB1', 'AB2', 'AB3']);
});

it('нумерует независимо для каждой услуги', function () {
    $first = Service::factory()->create(['abbreviation' => 'A']);
    $second = Service::factory()->create(['abbreviation' => 'B']);

    submitTicket($this, $first);
    submitTicket($this, $second);
    submitTicket($this, $first);
    submitTicket($this, $second);

    expect(Ticket::orderBy('id')->pluck('number')->all())
        ->toBe(['A1', 'B1', 'A2', 'B2']);
});

it('продолжает нумерацию с последнего номера счётчика услуги', function () {
    $service = Service::factory()->create(['abbreviation' => 'AB']);

    ServiceCounter::create([
        'service_id' => $service->id,
        'last_number' => 42,
    ]);

    submitTicket($this, $service);

    expect(Ticket::latest('id')->first()->number)->toBe('AB43');
});

it('завершённые тикеты сохраняют сквозную нумерацию', function () {
    $service = Service::factory()->create(['abbreviation' => 'AB']);

    Ticket::factory()->completed()->create([
        'service_id' => $service->id,
        'number' => 'AB7',
    ]);

    // Счётчик ещё не создан: инициализируется по последнему номеру,
    // поэтому завершение тикетов нумерацию не сбрасывает.
    submitTicket($this, $service);

    expect(Ticket::latest('id')->first()->number)->toBe('AB8');
});
