<?php

use App\Enums\RolesEnum;
use App\Models\Role;
use App\Models\User;
use Tests\TestCase;

uses(TestCase::class)->in('Feature');

/**
 * Создаёт пользователя с ролью «Operator» и (опционально) привязывает услуги.
 */
function operator(array|int $services = []): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate(RolesEnum::OPERATOR->value));

    if ($services !== []) {
        $user->services()->attach($services);
    }

    return $user;
}

/**
 * Запускает дочерний PHP-процесс, который пытается забрать первый
 * ожидающий тикет (тот же lockForUpdate, что и в TakeTickets::getTicket()).
 *
 * Возвращает [процесс, pipes] — читатель stdout: $pipes[1].
 */
function startTicketGrabber(int $operatorId): array
{
    $connection = config('database.connections.mysql');

    $env = [
        'APP_ENV' => 'testing',
        'APP_KEY' => (string) config('app.key'),
        'DB_CONNECTION' => 'mysql',
        'DB_HOST' => (string) $connection['host'],
        'DB_PORT' => (string) $connection['port'],
        'DB_DATABASE' => (string) $connection['database'],
        'DB_USERNAME' => (string) $connection['username'],
        'DB_PASSWORD' => (string) $connection['password'],
        'CACHE_STORE' => 'array',
        'QUEUE_CONNECTION' => 'sync',
        'SESSION_DRIVER' => 'array',
        'BROADCAST_CONNECTION' => 'null',
        'MAIL_MAILER' => 'array',
    ];

    $process = proc_open(
        PHP_BINARY.' '.__DIR__.'/scripts/grab-ticket.php '.$operatorId,
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        base_path(),
        $env,
    );

    return [$process, $pipes];
}