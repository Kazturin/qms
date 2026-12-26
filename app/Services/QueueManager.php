<?php

namespace App\Services;

use App\Enums\TicketStatusEnum;
use App\Events\QueueUpdated;
use App\Events\TicketCalled;
use App\Models\Ticket;
use App\Models\User;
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
     * Возвращает тикет или null, если очередь пуста либо оператор занят.
     *
     * Блокировки оператора и талона исключают параллельное назначение
     * одного талона двум операторам и повторный вызов до завершения текущего.
     */
    public function callNext(array $serviceIds, int $operatorId): ?Ticket
    {
        $ticket = DB::transaction(function () use ($serviceIds, $operatorId) {
            User::whereKey($operatorId)->lockForUpdate()->firstOrFail();

            if ($this->currentForOperator($operatorId)) {
                return null;
            }

            $ticket = $this->firstWaitingQuery($serviceIds)
                ->lockForUpdate() // Блокируем строку на время транзакции
                ->first();

            if (!$ticket) {
                return null;
            }

            // Назначаем оператора и меняем статус.
            $ticket->operator_id = $operatorId;
            $ticket->status = TicketStatusEnum::STATUS_IN_PROGRESS;
            $ticket->called_at = now();
            $ticket->save();

            return $ticket;
        }, 3);

        if ($ticket) {
            event(new TicketCalled($ticket));

            QueueUpdated::dispatch($ticket->service_id, [
                'number' => $ticket->number,
                'operator' => [
                    'number' => $ticket->operator->number,
                ],
            ]);
        }

        return $ticket;
    }

    public function currentForOperator(int $operatorId): ?Ticket
    {
        return Ticket::issuedToday()
            ->where('operator_id', $operatorId)
            ->where('status', TicketStatusEnum::STATUS_IN_PROGRESS)
            ->oldest('id')
            ->first();
    }

    public function complete(Ticket $ticket, int $operatorId): bool
    {
        $updated = Ticket::issuedToday()
            ->whereKey($ticket->id)
            ->where('operator_id', $operatorId)
            ->where('status', TicketStatusEnum::STATUS_IN_PROGRESS)
            ->update(['status' => TicketStatusEnum::STATUS_COMPLETED]);

        if ($updated) {
            QueueUpdated::dispatch($ticket->service_id);
        }

        return $updated > 0;
    }

    public function expirePreviousDays(): int
    {
        [$count, $serviceIds] = DB::transaction(function () {
            $query = Ticket::whereIn('status', [
                TicketStatusEnum::STATUS_WAITING,
                TicketStatusEnum::STATUS_IN_PROGRESS,
            ])->where('created_at', '<', Ticket::startOfWorkday());

            $serviceIds = (clone $query)->lockForUpdate()->pluck('service_id')->unique();
            $count = $query->update(['status' => TicketStatusEnum::STATUS_EXPIRED]);

            return [$count, $serviceIds];
        }, 3);

        foreach ($serviceIds as $serviceId) {
            QueueUpdated::dispatch($serviceId);
        }

        return $count;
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
     * Сколько тикетов вызвал оператор за текущий рабочий день.
     */
    public function countInvitedToday(int $operatorId): int
    {
        return Ticket::issuedToday()
            ->where('operator_id', $operatorId)
            ->count();
    }

    /**
     * Последние вызовы текущего рабочего дня для публичного табло.
     */
    public function recentCallsForDisplay(int $limit = 11): array
    {
        return Ticket::calledToday()
            ->whereNotNull('operator_id')
            ->with('operator:id,number')
            ->orderByDesc('called_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'number', 'operator_id', 'called_at'])
            ->toArray();
    }

    /**
     * Базовый запрос очереди ожидания: услуги, статус «ожидает»,
     * по порядку выдачи в пределах текущего рабочего дня.
     */
    protected function firstWaitingQuery(array $serviceIds)
    {
        return Ticket::issuedToday()->with('service')
            ->whereIn('service_id', $serviceIds)
            ->where('status', TicketStatusEnum::STATUS_WAITING)
            ->orderBy('id');
    }
}
