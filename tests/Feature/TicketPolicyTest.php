<?php

use App\Enums\TicketStatusEnum;
use App\Filament\Resources\TicketResource\Pages\EditTicket;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('оператор видит и обновляет только свои тикеты', function () {
    $mine = operator();
    $other = operator();

    $ticket = Ticket::factory()->inProgress($mine)->create();

    expect($mine->can('view', $ticket))->toBeTrue()
        ->and($mine->can('update', $ticket))->toBeTrue()
        ->and($other->can('view', $ticket))->toBeFalse()
        ->and($other->can('update', $ticket))->toBeFalse();
});

it('чужой оператор не может открыть чужой тикет в админке', function () {
    $mine = operator();
    $other = operator();

    $ticket = Ticket::factory()->inProgress($mine)->create();

    $this->actingAs($other)
        ->get(route('filament.admin.resources.tickets.edit', $ticket))
        ->assertForbidden();
});

it('не-оператор не имеет доступа ни к списку, ни к тикету', function () {
    $plain = User::factory()->create();
    $ticket = Ticket::factory()->inProgress(operator())->create();

    expect($plain->can('viewAny', Ticket::class))->toBeFalse()
        ->and($plain->can('view', $ticket))->toBeFalse()
        ->and($plain->can('update', $ticket))->toBeFalse();
});

it('только операторы видят список тикетов', function () {
    expect(operator()->can('viewAny', Ticket::class))->toBeTrue()
        ->and(User::factory()->create()->can('viewAny', Ticket::class))->toBeFalse();
});

it('свободный тикет (без оператора) недоступен для просмотра никому из операторов', function () {
    $ticket = Ticket::factory()->create(); // status = WAITING, operator_id = null

    expect(operator()->can('view', $ticket))->toBeFalse();
});

it('форма редактирования отклоняет неизвестный статус', function () {
    $operator = operator();
    $ticket = Ticket::factory()->inProgress($operator)->create();
    $this->actingAs($operator);

    Livewire::test(EditTicket::class, ['record' => $ticket->getRouteKey()])
        ->fillForm(['status' => '9'])
        ->call('save')
        ->assertHasFormErrors(['status' => \Illuminate\Validation\Rules\Enum::class]);

    expect($ticket->fresh()->status)->toBe(TicketStatusEnum::STATUS_IN_PROGRESS);
});
