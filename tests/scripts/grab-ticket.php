<?php

/**
 * Дочерний «оператор»: забирает первый ожидающий тикет сегодня.
 * Логика повторяет TakeTickets::getTicket() — SELECT ... FOR UPDATE
 * внутри транзакции. ID тикета печатается в stdout (или «none»).
 *
 * Запуск: php tests/scripts/grab-ticket.php <operator_id>
 */

require __DIR__.'/../../vendor/autoload.php';

$app = require_once __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Ticket;
use Illuminate\Support\Facades\DB;

$operatorId = (int) ($argv[1] ?? 0);

$ticket = DB::transaction(function () use ($operatorId) {
    $ticket = Ticket::query()
        ->where('status', Ticket::STATUS_WAITING)
        ->whereDate('created_at', now()->toDateString())
        ->orderBy('id')
        ->lockForUpdate() // Та же блокировка строки, что и в TakeTickets::getTicket()
        ->first();

    if (! $ticket) {
        return null;
    }

    $ticket->operator_id = $operatorId;
    $ticket->status = Ticket::STATUS_IN_PROGRESS;
    $ticket->save();

    return $ticket;
});

echo $ticket ? $ticket->id : 'none';