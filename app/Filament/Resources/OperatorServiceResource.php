<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OperatorServiceResource\Pages;
use App\Filament\Resources\OperatorServiceResource\RelationManagers;
use App\Models\OperatorService;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Bus\UniqueLock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Validation\Rules\Unique;

class OperatorServiceResource extends Resource
{
    protected static ?string $model = OperatorService::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?int $navigationSort = 2;

     public static function getModelLabel(): string
    {
        return __('Assignment of Service to Operator');
    }

    public static function getNavigationLabel(): string
    {
        return __('Assignment of Service to Operator');
    }

    public static function getPluralLabel(): ?string
    {
        return static::getNavigationLabel();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('operator_id')
                    ->label('Оператор')
                    ->required()
                    ->options(fn() => User::pluck('name', 'id')->toArray()),
                Forms\Components\Select::make('service_id')
                    ->label('Қызмет')
                    ->required()
                    ->options(fn() => Service::pluck('name', 'id')->toArray())
                    ->unique('operator_services', 'service_id', null, true, function($rule, callable $get){
        return $rule->where('operator_id', $get('operator_id'))
                            ->where('service_id', $get('service_id'));
    })
            ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('operator.name')
                    ->label('Оператор')
                    ->searchable(),
                Tables\Columns\TextColumn::make('service.name')
                ->Label(__('Service'))
                ->searchable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOperatorServices::route('/'),
            'create' => Pages\CreateOperatorService::route('/create'),
            'edit' => Pages\EditOperatorService::route('/{record}/edit'),
        ];
    }
}
