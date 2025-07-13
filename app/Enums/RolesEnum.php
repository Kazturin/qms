<?php
namespace App\Enums;

enum RolesEnum: string
{
    case ADMIN = 'Admin';
    case MANAGER = 'Manager';
    case OPERATOR = 'Operator';

    public function getLabel(): string
    {
        return match ($this) {
            self::ADMIN => 'Админ',
            self::MANAGER => 'Менеджер',
            self::OPERATOR => 'Оператор',
        };
    }
}