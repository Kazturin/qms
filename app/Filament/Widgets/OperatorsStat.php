<?php

namespace App\Filament\Widgets;

use App\Enums\TicketStatusEnum;
use App\Models\Ticket;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class OperatorsStat extends ChartWidget
{
    protected static ?string $heading = 'Chart';
    protected static ?int $sort = 4;
    protected static ?string $maxHeight = '300px';
    protected int|string|array $columnSpan = 1;


    public function getHeading(): string
    {
        return __('Technical secretaries');
    }

    protected function getData(): array
    {
        $query = Ticket::issuedToday()
            ->join('users', 'users.id', '=', 'tickets.operator_id')
            ->select('users.name', DB::raw('count(*) as count'))
            ->where('tickets.status',TicketStatusEnum::STATUS_COMPLETED)
            ->groupBy('users.name')
            ->orderBy('count','desc')
            ->limit(10)
            //->asArray()
            ->get();

        return [
            'datasets' => [
                [
                    'label' => __('Completed coupons'),
                    'data' => $query->pluck('count'),
                    'backgroundColor' => [
                        'rgba(54, 162, 235, .6)',
                    ],
                    'borderColor' => [
                        'rgba(54, 162, 235, .8)'
                    ],
                ],
            ],
            'labels' => $query->pluck('name'),
        ];
    }
    protected function getType(): string
    {
        return 'bar';
    }
}
