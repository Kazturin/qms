<?php

namespace App\Services;

use App\Events\TicketCreatedEvent;
use App\Events\QueueUpdated;
use App\Models\Service;
use App\Models\ServiceCounter;
use App\Models\Ticket;
use Illuminate\Database\QueryException;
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
     * Создаёт тикет для услуги. Номер выдаётся из таблицы-счётчика
     * service_counters атомарным инкрементом, поэтому два параллельных
     * запроса получают разные номера даже когда тикетов ещё нет.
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
     * Очередь не сбрасывается ежедневно, поэтому сравниваем по id
     * (порядку выдачи), а не по номеру — строковое сравнение номеров
     * («A10» < «A9») неверен.
     */
    public function peopleAhead(Ticket $ticket): int
    {
        if (!$ticket->isWaiting()) {
            return 0;
        }

        return Ticket::where('service_id', $ticket->service_id)
            ->where('status', Ticket::STATUS_WAITING)
            ->where('id', '<', $ticket->id)
            ->count();
    }

    /**
     * Номер следующего тикета услуги: префикс-аббревиатура + счётчик + 1.
     *
     * Инкремент last_number выполняется одним атомарным UPDATE
     * (last_number = last_number + 1) с row-lock'ом строки счётчика:
     * параллельные транзакции встают в очередь и получают разные номера.
     * В отличие от чтения последнего тикета, работает и когда тикетов
     * ещё не было вообще.
     */
    protected function nextNumberFor(Service $service): string
    {
        try {
            $counter = ServiceCounter::firstOrCreate(
                ['service_id' => $service->id],
                // Существующие услуги (созданные до внедрения счётчиков)
                // продолжают нумерацию с последнего выпущенного номера.
                ['last_number' => $this->lastIssuedNumber($service)],
            );
        } catch (QueryException) {
            // Параллельный запрос уже создал строку счётчика (гонка на
            // первом тикете услуги). Locking-read видит актуальную строку.
            $counter = ServiceCounter::where('service_id', $service->id)
                ->lockForUpdate()
                ->firstOrFail();
        }

        $counter->increment('last_number');

        return $service->abbreviation . $counter->last_number;
    }

    /**
     * Последний выпущенный номер услуги (для инициализации счётчика).
     */
    protected function lastIssuedNumber(Service $service): int
    {
        $last = Ticket::where('service_id', $service->id)
            ->orderByDesc('id')
            ->value('number');

        return (int) preg_replace('/[^0-9]/', '', (string) $last);
    }
}
