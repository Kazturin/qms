<?php

namespace App\Services;

use App\Events\QueueUpdated;
use App\Events\TicketCalled;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Очередь на вызов: выбор и назначение тикетов операторами,
 * список ожидания и данные для табло. Бизнес-логика вызова
 * (транзакция + блокировка строки + broadcast-события) живёт здесь,
 * а не в Filament-странице или Livewire-компоненте.
 */
class QueueManager
{
    /**
     * Назначает оператору первый ожидающий тикет его услуг.
     * Возвращает тикет или null, если очередь пуста.
     *
     * Очередь не сбрасывается ежедневно: нумерация талонов тоже
     * непрерывна, поэтому фильтр по дате здесь убран (иначе очередь
     * «замораживалась» бы на сутки, а номера продолжали расти).
     *
     * Строка блокируется (lockForUpdate) на время транзакции, поэтому
     * параллельные вызовы не могут назначить один тикет двум операторам.
     */
    public function callNext(array $serviceIds, int $operatorId): ?Ticket
    {
        return DB::transaction(function () use ($serviceIds, $operatorId) {
            $ticket = $this->firstWaitingQuery($serviceIds)
                ->lockForUpdate() // Блокируем строку на время транзакции
                ->first();

            if (!$ticket) {
                return null;
            }

            // Назначаем оператора и меняем статус.
            $ticket->operator_id = $operatorId;
            $ticket->status = Ticket::STATUS_IN_PROGRESS;
            $ticket->save();

            // Уведомляем владельца талона и обновляем очереди.
            event(new TicketCalled($ticket));

            QueueUpdated::dispatch($ticket->service_id, [
                'number' => $ticket->number,
                'operator' => [
                    'number' => $ticket->operator->number,
                ],
            ]);

            return $ticket;
        }, 3);
    }

    /**
     * Ожидающие тикеты указанных услуг (для списка оператора).
     */
    public function waitingTickets(array $serviceIds, int $limit = 20): Collection
    {
        return $this->firstWaitingQuery($serviceIds)
            ->limit($limit)
            ->get();
    }

    /**
     * Первый ожидающий тикет без блокировки (без назначения).
     */
    public function firstWaiting(array $serviceIds): ?Ticket
    {
        return $this->firstWaitingQuery($serviceIds)->first();
    }

    /**
     * Сколько тикетов обслужил оператор сегодня (статистика дня).
     */
    public function countServedToday(int $operatorId): int
    {
        return Ticket::where('operator_id', $operatorId)
            ->whereDate('created_at', now()->toDateString())
            ->count();
    }

    /**
     * Активные (в работе) тикеты для публичного табло.
     */
    public function activeForDisplay(int $limit = 11): array
    {
        return Ticket::where('status', Ticket::STATUS_IN_PROGRESS)
            ->with('operator')
            ->orderBy('updated_at', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Базовый запрос очереди ожидания: услуги, статус «ожидает»,
     * по порядку выдачи. Без фильтра по дате — очередь живая.
     */
    protected function firstWaitingQuery(array $serviceIds)
    {
        return Ticket::with('service')
            ->whereIn('service_id', $serviceIds)
            ->where('status', Ticket::STATUS_WAITING)
            ->orderBy('id');
    }
}
