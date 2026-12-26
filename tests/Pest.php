<?php

use App\Enums\RolesEnum;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

uses(TestCase::class)->in('Feature');

/**
 * Усикает все таблицы, кроме migrations.
 *
 * Нужен наборам тестов на DatabaseTruncation: этот трейт чистит таблицы
 * ПЕРЕД каждым тестом, но после последнего теста класса в БД остаются
 * закоммичанные строки, а RefreshDatabase в других файлах откатывает
 * только свои транзакции и такой мусор не убирает.
 */
function truncateDatabase(): void
{
    DB::statement('SET FOREIGN_KEY_CHECKS=0');

    foreach (DB::select('SHOW TABLES') as $row) {
        $table = current((array) $row);

        if ($table !== 'migrations') {
            DB::table($table)->truncate();
        }
    }

    DB::statement('SET FOREIGN_KEY_CHECKS=1');
}

/**
 * Полный путь посетителя: открыть форму подтверждения (GET выдаёт
 * одноразовый токен) и отправить её (POST создаёт тикет).
 *
 * Отдельный «слепой» POST на /ticket-create/{service} тикет не создаёт —
 * это отдельный тест, см. TicketSubmitTest.
 */
function submitTicket(TestCase $test, Service $service): TestResponse
{
    $token = ticketToken($test, $service);

    return $test->post(route('ticket-submit', $service), ['confirmation' => $token]);
}

/**
 * Открывает форму и достаёт из неё одноразовый токен подтверждения.
 * Токен берётся из разметки, а не из сессии: так тест проверяет именно
 * контракт «форма отдаёт токен», а не устройство SiteController.
 */
function ticketToken(TestCase $test, Service $service): string
{
    $response = $test->get(route('ticket-create', $service))->assertOk();
    $cookie = $response->getCookie(config('session.cookie'));
    $test->withCookie($cookie->getName(), $cookie->getValue());

    preg_match('/name="confirmation"\s+value="([^"]+)"/', $response->content(), $matches);

    expect($matches[1] ?? null)->toBeString();

    return $matches[1];
}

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
 * ожидающий тикет (тот же lockForUpdate, что и в QueueManager::callNext()).
 *
 * Возвращает [процесс, pipes] — читатель stdout: $pipes[1].
 */
function startTicketGrabber(int $operatorId): array
{
    return startTicketProcess('grab-ticket.php', [(string) $operatorId]);
}

function startTicketProcess(string $script, array $arguments): array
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
        [PHP_BINARY, __DIR__.'/scripts/'.$script, ...$arguments],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        base_path(),
        $env,
    );

    return [$process, $pipes];
}
