<?php

use App\Events\TicketCreatedEvent;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('форма подтверждения по GET тикет не создаёт', function () {
    $service = Service::factory()->create(['abbreviation' => 'AB']);

    $this->get(route('ticket-create', $service))
        ->assertOk()
        ->assertSee('Талон алу');

    expect(Ticket::count())->toBe(0);
});

it('GET и HEAD не ограничиваются лимитом выпуска и не создают талон', function () {
    $service = Service::factory()->create();

    for ($i = 0; $i < 35; $i++) {
        $this->get(route('ticket-create', $service))->assertOk();
    }

    $this->head(route('ticket-create', $service))->assertOk();

    expect(Ticket::count())->toBe(0);
});

it('POST мимо формы тикет не создаёт', function () {
    $service = Service::factory()->create(['abbreviation' => 'AB']);

    // Прямой запрос без токена: ни бот с префетчем, ни чужой сайт
    // талон не создадут.
    $this->post(route('ticket-submit', $service))
        ->assertRedirect(route('ticket-create', $service))
        ->assertSessionHasErrors('confirmation');

    expect(Ticket::count())->toBe(0);
});

it('двойной сабмит одной формы не создаёт два тикета', function () {
    $service = Service::factory()->create(['abbreviation' => 'AB']);

    $token = ticketToken($this, $service);

    $this->post(route('ticket-submit', $service), ['confirmation' => $token])
        ->assertRedirect();

    // Тот же токен ещё раз — талон уже выдан, второй не нужен.
    $this->post(route('ticket-submit', $service), ['confirmation' => $token])
        ->assertRedirect(route('ticket-create', $service));

    expect(Ticket::count())->toBe(1);
});

it('даже восстановленный из старой сессии токен возвращает уже выпущенный талон', function () {
    Event::fake([TicketCreatedEvent::class]);
    $service = Service::factory()->create();
    $token = ticketToken($this, $service);

    $this->post(route('ticket-submit', $service), ['confirmation' => $token])->assertRedirect();
    $ticket = Ticket::sole();

    $this->withSession(['ticket_create_token.'.$service->id => $token]);
    session()->save();

    $this->post(route('ticket-submit', $service), ['confirmation' => $token])
        ->assertRedirect(route('ticket', $ticket->key));

    expect(Ticket::count())->toBe(1);
    Event::assertDispatchedTimes(TicketCreatedEvent::class, 1);
});

it('второй талон требует новой формы', function () {
    $service = Service::factory()->create(['abbreviation' => 'AB']);

    submitTicket($this, $service);
    submitTicket($this, $service);

    // Осознанный второй талон (например, на родственника) по-прежнему
    // возможен — блокировка только случайных дублей.
    expect(Ticket::count())->toBe(2);
});

it('токен привязан к услуге и не затирается соседней', function () {
    $first = Service::factory()->create(['abbreviation' => 'A']);
    $second = Service::factory()->create(['abbreviation' => 'B']);

    // Открыли формы обеих услуг, сабмитим первую: токен второй услуги
    // не должен мешать.
    $firstToken = ticketToken($this, $first);
    ticketToken($this, $second);

    $this->post(route('ticket-submit', $first), ['confirmation' => $firstToken])
        ->assertRedirect();

    expect(Ticket::count())->toBe(1)
        ->and(Ticket::sole()->service_id)->toBe($first->id);
});

it('лимит одной сессии не блокирует другого посетителя с того же IP', function () {
    $service = Service::factory()->create();

    for ($i = 0; $i < 5; $i++) {
        submitTicket($this, $service)->assertRedirect();
    }

    $token = ticketToken($this, $service);
    $this->post(route('ticket-submit', $service), ['confirmation' => $token])->assertStatus(429);

    $this->withCookie(config('session.cookie'), Str::random(40));
    submitTicket($this, $service)->assertRedirect();

    expect(Ticket::count())->toBe(6);
});

it('общий лимит POST по IP действует при смене сессии', function () {
    config(['tickets.submit_per_ip' => 3]);
    $service = Service::factory()->create();

    for ($i = 0; $i < 3; $i++) {
        $this->withCookie(config('session.cookie'), Str::random(40));
        submitTicket($this, $service)->assertRedirect();
    }

    $this->withCookie(config('session.cookie'), Str::random(40));
    submitTicket($this, $service)->assertStatus(429);
    $this->get(route('ticket-create', $service))->assertOk();

    expect(Ticket::count())->toBe(3);
});

it('POST требует CSRF токен при включённой проверке Laravel', function () {
    $service = Service::factory()->create();
    $token = ticketToken($this, $service);

    // Laravel автоматически пропускает CSRF-проверку в окружении testing.
    $this->app->instance('env', 'local');

    try {
        $this->post(route('ticket-submit', $service), ['confirmation' => $token])->assertStatus(419);

        expect(Ticket::count())->toBe(0);

        $this->post(route('ticket-submit', $service), [
            'confirmation' => $token,
            '_token' => session()->token(),
        ])->assertRedirect();

        expect(Ticket::count())->toBe(1);
    } finally {
        $this->app->instance('env', 'testing');
    }
});
