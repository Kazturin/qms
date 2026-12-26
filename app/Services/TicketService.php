<?php

namespace App\Services;

use App\Events\TicketCreatedEvent;
use App\Events\QueueUpdated;
use App\Models\Service;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Тонкий сервисный слой вокруг тикетов: создание, нумерация, отмена
 * и «сколько человек впереди». Вся бизнес-логика живёт здесь,
 * контроллеры и Livewire-компоненты остаются тонкими и тестируемыми.
 */
class TicketService
{
    /**
     * Создаёт тикет для услуги: номер выдаётся по порядку в пределах
     * услуги, строка последнего тикета блокируется на время транзакции,
     * чтобы два параллельных запроса не получили один номер.
     */
    public function create(Service $service): Ticket
    {
        return DB::transaction(function () use ($service) {
            $ticket = Ticket::create([
                'number' => $this->nextNumberFor($service),
                'operator_id' => null,
                'status' => Ticket::STATUS_WAITING,
                'service_id' => $service->id,
                'key' => Str::random(20),
            ]);

            event(new TicketCreatedEvent($ticket));

            return $ticket;
        });
    }

    /**
     * Отмена талона посетителем: статус «удалён» + уведомление очередей.
     */
    public function cancel(Ticket $ticket): void
    {
        $ticket->status = Ticket::STATUS_DELETED;
        $ticket->save();

        QueueUpdated::dispatch($ticket->service_id);
    }

    /**
     * Сколько ожидающих тикетов той же услуги стоят перед данным.
     */
    public function peopleAhead(Ticket $ticket): int
    {
        if (!$ticket->isWaiting()) {
            return 0;
        }

        return Ticket::where('service_id', $ticket->service_id)
            ->where('status', Ticket::STATUS_WAITING)
            ->where('number', '<', $ticket->number)
            ->whereDate('created_at', Carbon::today())
            ->count();
    }

    /**
     * Номер следующего тикета услуги: префикс-аббревиатура + последний номер + 1.
     * Вызывается только внутри транзакции create() с lockForUpdate().
     */
    protected function nextNumberFor(Service $service): string
    {
        // Блокируем строку последнего тикета услуги, пока не закоммитим транзакцию.
        $last = Ticket::where('service_id', $service->id)
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

        if ($last) {
            $number = (int) preg_replace('/[^0-9]/', '', $last->number);

            return $service->abbreviation . strval($number + 1);
        }

        return $service->abbreviation . '1';
    }
}
