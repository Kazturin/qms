<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Ticket;
use App\Services\TicketService;
use App\Services\TurnstileService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SiteController extends Controller
{
    /**
     * Префикс ключа сессии, в котором хранятся одноразовые токены
     * подтверждения записи. Ключ дописывается id услуги, поэтому
     * токены разных услуг не затирают друг друга.
     */
    private const TOKEN_KEY_PREFIX = 'ticket_create_token';

    public function __construct(
        private readonly TicketService $ticketService,
        private readonly TurnstileService $turnstile,
    ) {}

    public function services()
    {
        $services = Service::all();
        return view('site.services', compact('services'));
    }

    public function servicesPrint()
    {
        $services = Service::all();
        return view('site.services-print', compact('services'));
    }

    /**
     * Форма подтверждения записи. QR со стены ведёт именно сюда, поэтому
     * этот GET обязан оставаться безопасным: он ничего не создаёт.
     *
     * Вместе с формой выдаётся одноразовый токен — от дублей талонов
     * (двойной тап, back-button, повторная отправка).
     */
    public function ticketCreateForm(Request $request, Service $service)
    {
        $token = Str::random(40);

        $request->session()->put($this->tokenKey($service), $token);

        return response()->view('site.ticket-create', [
            'service' => $service,
            'token' => $token,
            'turnstileEnabled' => $this->turnstile->enabled(),
        ])->header('Cache-Control', 'no-store, private');
    }

    /**
     * Создаёт тикет. Вызывается только из формы ticketCreateForm().
     *
     * TicketService гарантирует однократный выпуск для токена даже
     * при параллельных запросах. После выпуска токен удаляется из сессии.
     */
    public function ticketCreate(Request $request, Service $service)
    {
        $key = $this->tokenKey($service);
        $expected = $request->session()->get($key);
        $provided = $request->input('confirmation');

        if (! is_string($expected) || ! is_string($provided)
            || ! hash_equals($expected, $provided)) {
            return redirect()
                ->route('ticket-create', $service)
                ->withErrors(['confirmation' => 'Запись не подтверждена. Обновите страницу.']);
        }

        if (! $this->turnstile->verify($request->input('cf-turnstile-response'), $request->getHost())) {
            return redirect()
                ->route('ticket-create', $service)
                ->withErrors(['turnstile' => 'Не удалось пройти проверку. Попробуйте ещё раз.']);
        }

        $ticket = $this->ticketService->create($service, $provided);

        $request->session()->forget($key);

        return redirect()->route('ticket', ['key' => $ticket->key]);
    }

    public function ticket(string $key)
    {
        $ticket = Ticket::where('key', $key)->first();

        if (!$ticket) {
            abort(404);
        }

        return view('site.ticket', compact('ticket'));
    }

    public function display()
    {
        // Данные табло загружает Livewire-компонент <livewire:tickets-display>.
        return view('site.display');
    }

    private function tokenKey(Service $service): string
    {
        return self::TOKEN_KEY_PREFIX.'.'.$service->id;
    }
}
