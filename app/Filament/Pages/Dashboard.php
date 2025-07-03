<?php

namespace App\Filament\Pages;

class Dashboard extends \Filament\Pages\Dashboard
{
    protected int | string | array $columnSpan = 2;
   public function getColumns(): int | string | array
    {
        return [
        'md' => 1,
        'xl' => 2,
    ];
    }
}