<?php

namespace App\Services;

use App\Enums\TicketStatusEnum;
use App\Events\TicketCreatedEvent;
use App\Events\QueueUpdated;
use App\Models\Service;
use App\Models\ServiceCounter;
use App\Models\Ticket;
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
     * Выпуск талонов одной услуги сериализуется блокировкой строки услуги.
     * Повторный запрос с тем же подтверждением получает уже выпущенный талон.
     */
    public function create(Service $service, ?string $confirmation = null): Ticket
    {
        return DB::transaction(function () use ($service, $confirmation) {
            $service = Service::query()->lockForUpdate()->findOrFail($service->id);
            $confirmationHash = $confirmation === null
                ? null
                : hash('sha256', $service->id.':'.$confirmation);

            if ($confirmationHash !== null) {
                $existingTicket = Ticket::where('confirmation_hash', $confirmationHash)->first();

                if ($existingTicket !== null) {
                    return $existingTicket;
                }
            }

            $ticket = Ticket::create([
                'number' => $this->nextNumberFor($service),
                'operator_id' => null,
                'status' => TicketStatusEnum::STATUS_WAITING,
                'service_id' => $service->id,
                'key' => Str::random(20),
                'confirmation_hash' => $confirmationHash,
            ]);

            event(new TicketCreatedEvent($ticket));

            return $ticket;
        });
    }

    /**
     * Отмена ожидающего талона посетителем с уведомлением очередей.
     */
    public function cancel(Ticket $ticket): void
    {
        $updated = Ticket::issuedToday()
            ->whereKey($ticket->id)
            ->whereNull('operator_id')
            ->where('status', TicketStatusEnum::STATUS_WAITING)
            ->update(['status' => TicketStatusEnum::STATUS_CANCELLED]);

        if ($updated) {
            QueueUpdated::dispatch($ticket->service_id);
        }
    }

    /**
     * Сколько ожидающих тикетов той же услуги стоят перед данным.
     * Порядок выдачи определяется по id, поскольку строковое сравнение
     * номеров («A10» < «A9») неверно.
     */
    public function peopleAhead(Ticket $ticket): int
    {
        if (!$ticket->isWaiting()) {
            return 0;
        }

        return Ticket::issuedToday()
            ->where('service_id', $ticket->service_id)
            ->where('status', TicketStatusEnum::STATUS_WAITING)
            ->where('id', '<', $ticket->id)
            ->count();
    }

    /**
     * Номер следующего тикета услуги: префикс-аббревиатура + счётчик + 1.
     *
     * Вызывается внутри транзакции после блокировки строки услуги,
     * поэтому чтение и инкремент счётчика сериализованы.
     */
    protected function nextNumberFor(Service $service): string
    {
        $counter = ServiceCounter::firstOrCreate(
            ['service_id' => $service->id],
            ['last_number' => $this->lastIssuedNumber($service)],
        );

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
