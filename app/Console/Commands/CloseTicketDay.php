<?php

namespace App\Console\Commands;

use App\Services\QueueManager;
use Illuminate\Console\Command;

class CloseTicketDay extends Command
{
    protected $signature = 'tickets:close-day';

    protected $description = 'Закрывает необслуженные талоны предыдущих рабочих дней';

    public function handle(QueueManager $queue): int
    {
        $count = $queue->expirePreviousDays();

        $this->info("Просрочено талонов: {$count}");

        return self::SUCCESS;
    }
}
