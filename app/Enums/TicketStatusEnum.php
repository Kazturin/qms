<?php
namespace App\Enums;

enum TicketStatusEnum: int
{
    case STATUS_WAITING = 0;
    case STATUS_IN_PROGRESS = 1;
    case STATUS_ARCHIVED = 2;
    case STATUS_DELETED = 3;

    public function getLabel(): string
    {
        return match ($this) {
            self::STATUS_WAITING => 'В очереди',
            self::STATUS_IN_PROGRESS => 'В работе',
            self::STATUS_ARCHIVED => 'Архив',
            self::STATUS_DELETED => 'Удален',
        };
    }
}