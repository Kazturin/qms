<?php

use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('нумерует тикеты в пределах услуги, начиная с 1', function () {
    $service = Service::factory()->create(['abbreviation' => 'AB']);

    $this->get(route('ticket-create', $service));
    $this->get(route('ticket-create', $service));
    $this->get(route('ticket-create', $service));

    expect(Ticket::orderBy('id')->pluck('number')->all())
        ->toBe(['AB1', 'AB2', 'AB3']);
});

it('нумерует независимо для каждой услуги', function () {
    $first = Service::factory()->create(['abbreviation' => 'A']);
    $second = Service::factory()->create(['abbreviation' => 'B']);

    $this->get(route('ticket-create', $first));
    $this->get(route('ticket-create', $second));
    $this->get(route('ticket-create', $first));
    $this->get(route('ticket-create', $second));

    expect(Ticket::orderBy('id')->pluck('number')->all())
        ->toBe(['A1', 'B1', 'A2', 'B2']);
});

it('продолжает нумерацию с последнего тикета услуги', function () {
    $service = Service::factory()->create(['abbreviation' => 'AB']);

    Ticket::factory()->create(['service_id' => $service->id, 'number' => 'AB42']);

    $this->get(route('ticket-create', $service));

    expect(Ticket::latest('id')->first()->number)->toBe('AB43');
});

it('архивные и удалённые тикеты не сбрасывают нумерацию', function () {
    $service = Service::factory()->create(['abbreviation' => 'AB']);

    Ticket::factory()->archived()->create([
        'service_id' => $service->id,
        'number' => 'AB7',
    ]);

    $this->get(route('ticket-create', $service));

    expect(Ticket::latest('id')->first()->number)->toBe('AB8');
});