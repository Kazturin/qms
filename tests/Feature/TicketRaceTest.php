<?php

use App\Enums\TicketStatusEnum;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;

// DatabaseTruncation (а не RefreshDatabase): данные коммитятся в БД,
// поэтому дочерние процессы-операторы их реально видят.
uses(DatabaseTruncation::class);

// DatabaseTruncation чистит таблицы ПЕРЕД каждым тестом, но после
// последнего теста класса в БД остаются закоммичанные строки. RefreshDatabase
// в других файлах откатывает только свои транзакции и этот мусор не уберёт —
// тесты, идущие после этого файла, стартуют с «грязной» БД. Убираем за собой
// (после каждого теста, пока приложение живо).
afterEach(fn () => truncateDatabase());

it('параллельный выпуск погашает одно подтверждение один раз и сохраняет нумерацию', function () {
    $service = Service::factory()->create(['abbreviation' => 'AB']);

    $processes = DB::transaction(function () use ($service) {
        Service::whereKey($service->id)->lockForUpdate()->firstOrFail();

        $processes = [
            startTicketProcess('issue-ticket.php', [(string) $service->id, 'same-confirmation']),
            startTicketProcess('issue-ticket.php', [(string) $service->id, 'same-confirmation']),
            startTicketProcess('issue-ticket.php', [(string) $service->id, 'other-confirmation']),
        ];

        foreach ($processes as [$process, $pipes]) {
            expect(trim((string) fgets($pipes[2])))->toBe('ready');
        }

        return $processes;
    });

    $ids = [];

    foreach ($processes as [$process, $pipes]) {
        $ids[] = (int) stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        expect(proc_close($process))->toBe(0, $error);
    }

    expect($ids[0])->toBeGreaterThan(0)->toBe($ids[1])
        ->and($ids[2])->toBeGreaterThan(0)->not->toBe($ids[0])
        ->and(Ticket::orderBy('id')->pluck('number')->all())->toBe(['AB1', 'AB2']);
});

it('два параллельных вызова не назначают один тикет двум операторам', function () {
    $service = Service::factory()->create();
    Ticket::factory()->count(5)->create(['service_id' => $service->id]);

    $operatorA = operator();
    $operatorB = operator();

    // Оба процесса стартуют одновременно и борются за первые тикеты.
    [$processA, $pipesA] = startTicketGrabber($operatorA->id);
    [$processB, $pipesB] = startTicketGrabber($operatorB->id);

    $gotA = (int) stream_get_contents($pipesA[1]);
    $gotB = (int) stream_get_contents($pipesB[1]);

    fclose($pipesA[1]);
    fclose($pipesB[1]);
    proc_close($processA);
    proc_close($processB);

    expect($gotA)->toBeGreaterThan(0)
        ->and($gotB)->toBeGreaterThan(0)
        ->and($gotA)->not->toBe($gotB, 'Один тикет назначили двум операторам!');

    $ticketA = Ticket::find($gotA);
    $ticketB = Ticket::find($gotB);

    expect($ticketA->operator_id)->toBe($operatorA->id)
        ->and($ticketA->status)->toBe(TicketStatusEnum::STATUS_IN_PROGRESS)
        ->and($ticketA->called_at)->not->toBeNull()
        ->and($ticketB->operator_id)->toBe($operatorB->id)
        ->and($ticketB->status)->toBe(TicketStatusEnum::STATUS_IN_PROGRESS)
        ->and($ticketB->called_at)->not->toBeNull();
});

it('один оператор при параллельных вызовах получает только один текущий тикет', function () {
    $service = Service::factory()->create();
    Ticket::factory()->count(2)->create(['service_id' => $service->id]);
    $operator = operator();

    $processes = [startTicketGrabber($operator->id), startTicketGrabber($operator->id)];
    $ids = [];

    foreach ($processes as [$process, $pipes]) {
        $ids[] = (int) stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        expect(proc_close($process))->toBe(0, $error);
    }

    expect(array_filter($ids))->toHaveCount(1)
        ->and(Ticket::where('status', TicketStatusEnum::STATUS_IN_PROGRESS)->count())->toBe(1)
        ->and(Ticket::where('status', TicketStatusEnum::STATUS_WAITING)->count())->toBe(1);
});

it('lockForUpdate блокирует второго оператора, пока первая транзакция не закоммичена', function () {
    $service = Service::factory()->create();
    $first = Ticket::factory()->create(['service_id' => $service->id]);
    $second = Ticket::factory()->create(['service_id' => $service->id]);

    $operatorA = operator();
    $operatorB = operator();

    $process = null;
    $pipes = null;

    DB::transaction(function () use ($first, $operatorA, $operatorB, &$process, &$pipes) {
        // Оператор A захватил первый тикет, но ещё не закоммитил.
        $locked = Ticket::whereKey($first->id)->lockForUpdate()->first();
        $locked->operator_id = $operatorA->id;
        $locked->status = TicketStatusEnum::STATUS_IN_PROGRESS;
        $locked->called_at = now();
        $locked->save();

        // Оператор B пытается забрать тикет, пока строка заблокирована.
        [$process, $pipes] = startTicketGrabber($operatorB->id);

        // Даём процессу время дойти до блокировки и зависнуть на ней.
        usleep(1_500_000);

        expect(proc_get_status($process)['running'])->toBeTrue(
            'Второй оператор должен ждать освобождения блокировки строки'
        );
    }); // Здесь транзакция коммитится — блокировка снимается.

    try {
        // После коммита B получает уже СЛЕДУЮЩИЙ тикет, а не захваченный A.
        $gotB = (int) stream_get_contents($pipes[1]);

        expect($gotB)->toBe($second->id)
            ->and(Ticket::find($first->id)->operator_id)->toBe($operatorA->id)
            ->and(Ticket::find($second->id)->operator_id)->toBe($operatorB->id);
    } finally {
        if ($process !== null && proc_get_status($process)['running']) {
            proc_terminate($process);
        }
        if ($pipes !== null) {
            fclose($pipes[1]);
            fclose($pipes[2]);
        }
        if ($process !== null) {
            proc_close($process);
        }
    }
});
