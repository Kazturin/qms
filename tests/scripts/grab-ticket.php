<?php

/**
 * Дочерний «оператор»: забирает первый ожидающий тикет сегодня.
 * Использует тот же сервис QueueManager::callNext(), что и Filament-страница,
 * включая SELECT ... FOR UPDATE внутри транзакции.
 * ID тикета печатается в stdout (или «none»).
 *
 * Запуск: php tests/scripts/grab-ticket.php <operator_id>
 */

require __DIR__.'/../../vendor/autoload.php';

$app = require_once __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Service;
use App\Services\QueueManager;

$operatorId = (int) ($argv[1] ?? 0);

// Забираем тикет из любой услуги — как «свободный» оператор.
$serviceIds = Service::query()->pluck('id')->all();

$ticket = app(QueueManager::class)->callNext($serviceIds, $operatorId);

echo $ticket ? $ticket->id : 'none';
