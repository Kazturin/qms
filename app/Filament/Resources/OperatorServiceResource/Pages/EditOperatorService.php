<?php

namespace App\Filament\Resources\OperatorServiceResource\Pages;

use App\Filament\Resources\OperatorServiceResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditOperatorService extends EditRecord
{
    protected static string $resource = OperatorServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
