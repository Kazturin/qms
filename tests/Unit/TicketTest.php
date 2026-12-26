<?php

use App\Enums\TicketStatusEnum;
use App\Models\Ticket;

it('isWaiting истинна только для неназначенного тикета в статусе WAITING', function () {
    expect((new Ticket([
        'status' => TicketStatusEnum::STATUS_WAITING,
        'operator_id' => null,
    ]))->isWaiting())->toBeTrue();

    expect((new Ticket([
        'status' => TicketStatusEnum::STATUS_WAITING,
        'operator_id' => 5,
    ]))->isWaiting())->toBeFalse();

    expect((new Ticket([
        'status' => TicketStatusEnum::STATUS_IN_PROGRESS,
        'operator_id' => null,
    ]))->isWaiting())->toBeFalse();
});

it('isCalled истинна, когда тикет назначен оператору', function () {
    expect((new Ticket([
        'status' => TicketStatusEnum::STATUS_IN_PROGRESS,
        'operator_id' => 5,
    ]))->isCalled())->toBeTrue();

    expect((new Ticket([
        'status' => TicketStatusEnum::STATUS_WAITING,
        'operator_id' => null,
    ]))->isCalled())->toBeFalse();
});