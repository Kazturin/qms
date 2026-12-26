<?php

namespace App\Filament\Resources;

use App\Enums\TicketStatusEnum;
use App\Filament\Resources\TicketResource\Pages;
use App\Filament\Resources\TicketResource\RelationManagers;
use App\Models\Ticket;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class TicketResource extends Resource
{
    protected static ?string $model = Ticket::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('Ticket');
    }

    public static function getNavigationLabel(): string
    {
        return __('Tickets');
    }

    public static function getPluralLabel(): ?string
    {
        return static::getNavigationLabel();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('number')
                    ->maxLength(10),
                Forms\Components\TextInput::make('operator_id')
                    ->numeric(),
                Forms\Components\Select::make('status')
                    ->options(TicketStatusEnum::class)
                    ->enum(TicketStatusEnum::class)
                    ->required(),
                Forms\Components\TextInput::make('service_id')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('key')
                    ->required()
                    ->maxLength(50),
            ]);
    }

     public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('service.name'),
                Tables\Columns\TextColumn::make('number'),
                Tables\Columns\TextColumn::make('operator.name'),
                Tables\Columns\TextColumn::make('status')
                    ->badge(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime(timezone: config('tickets.timezone')),
                Tables\Columns\TextColumn::make('called_at')
                    ->label(__('Called at'))
                    ->dateTime(timezone: config('tickets.timezone')),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime(timezone: config('tickets.timezone')),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(TicketStatusEnum::class),
                Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('created_at'),
                    ])->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_at'],
                                function (Builder $query, $date): Builder {
                                    $start = Carbon::parse($date, config('tickets.timezone'))->startOfDay();
                                    $end = $start->copy()->addDay();

                                    return $query
                                        ->where('created_at', '>=', $start->setTimezone(config('app.timezone')))
                                        ->where('created_at', '<', $end->setTimezone(config('app.timezone')));
                                },
                            );
                    })
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->headerActions([
                
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),

//                ExportBulkAction::make('table')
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
            'index' => Pages\ListTickets::route('/'),
            'create' => Pages\CreateTicket::route('/create'),
            'edit' => Pages\EditTicket::route('/{record}/edit'),
        ];
    }
}
