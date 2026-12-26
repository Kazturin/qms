<?php

use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.turnstile.site_key' => 'test-site-key',
        'services.turnstile.secret_key' => 'test-secret-key',
    ]);

    Http::preventStrayRequests();
});

it('показывает Turnstile на форме и отклоняет POST без ответа виджета', function () {
    $service = Service::factory()->create();

    $this->get(route('ticket-create', $service))
        ->assertOk()
        ->assertSee('class="cf-turnstile"', false)
        ->assertSee('test-site-key')
        ->assertDontSee('test-secret-key');

    $token = ticketToken($this, $service);

    $this->post(route('ticket-submit', $service), ['confirmation' => $token])
        ->assertRedirect(route('ticket-create', $service))
        ->assertSessionHasErrors('turnstile');

    expect(Ticket::count())->toBe(0);
    Http::assertNothingSent();
});

it('выпускает талон после успешной проверки Turnstile на сервере', function () {
    $service = Service::factory()->create();
    $hostname = parse_url(route('ticket-submit', $service), PHP_URL_HOST);

    Http::fake([
        'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
            'success' => true,
            'action' => 'ticket_create',
            'hostname' => $hostname,
        ]),
    ]);

    $token = ticketToken($this, $service);

    $response = $this->post(route('ticket-submit', $service), [
        'confirmation' => $token,
        'cf-turnstile-response' => 'challenge-token',
    ]);

    $response->assertRedirect(route('ticket', Ticket::sole()->key));

    Http::assertSent(fn (Request $request) =>
        $request->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
        && $request['secret'] === 'test-secret-key'
        && $request['response'] === 'challenge-token');
});

it('отклоняет ответ Turnstile при ошибке, неверном действии или чужом домене', function (array $result, int $status) {
    $service = Service::factory()->create();

    Http::fake([
        'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(array_merge([
            'success' => true,
            'action' => 'ticket_create',
            'hostname' => parse_url(route('ticket-submit', $service), PHP_URL_HOST),
        ], $result), $status),
    ]);

    $token = ticketToken($this, $service);

    $this->post(route('ticket-submit', $service), [
        'confirmation' => $token,
        'cf-turnstile-response' => 'challenge-token',
    ])->assertRedirect(route('ticket-create', $service))->assertSessionHasErrors('turnstile');

    expect(Ticket::count())->toBe(0);
})->with([
    'invalid token' => [['success' => false], 200],
    'wrong action' => [['action' => 'other'], 200],
    'wrong hostname' => [['hostname' => 'other.example'], 200],
    'service unavailable' => [[], 503],
]);

it('блокирует выпуск при ошибке соединения с Turnstile', function () {
    Http::fake([
        'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::failedConnection(),
    ]);

    $service = Service::factory()->create();
    $token = ticketToken($this, $service);

    $this->post(route('ticket-submit', $service), [
        'confirmation' => $token,
        'cf-turnstile-response' => 'challenge-token',
    ])->assertRedirect(route('ticket-create', $service))->assertSessionHasErrors('turnstile');

    expect(Ticket::count())->toBe(0);
});

it('блокирует выпуск при неполной конфигурации Turnstile', function () {
    config(['services.turnstile.secret_key' => null]);
    $service = Service::factory()->create();
    $token = ticketToken($this, $service);

    $this->post(route('ticket-submit', $service), [
        'confirmation' => $token,
        'cf-turnstile-response' => 'challenge-token',
    ])->assertRedirect(route('ticket-create', $service))->assertSessionHasErrors('turnstile');

    expect(Ticket::count())->toBe(0);
    Http::assertNothingSent();
});
