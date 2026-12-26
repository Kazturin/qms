<?php

use App\Models\Service;
use App\Services\TicketService;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$service = Service::findOrFail($argv[1]);
fwrite(STDERR, "ready\n");
$ticket = app(TicketService::class)->create($service, $argv[2]);

echo $ticket->id;
