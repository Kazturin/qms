<?php
namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TicketStatusEnum: int implements HasLabel
{
    case STATUS_WAITING = 0;
    case STATUS_IN_PROGRESS = 1;
    case STATUS_COMPLETED = 2;
    case STATUS_CANCELLED = 3;
    case STATUS_EXPIRED = 4;

    public function getLabel(): string
    {
        return match ($this) {
            self::STATUS_WAITING => 'В очереди',
            self::STATUS_IN_PROGRESS => 'В работе',
            self::STATUS_COMPLETED => 'Завершён',
            self::STATUS_CANCELLED => 'Отменён',
            self::STATUS_EXPIRED => 'Просрочен',
        };
    }
}
