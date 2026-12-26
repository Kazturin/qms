<?php

namespace App\Filament\Widgets;

use App\Enums\TicketStatusEnum;
use App\Models\Ticket;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class ServicesStat extends ChartWidget
{
    protected static ?string $heading = 'Chart';
    protected static ?int $sort = 4;
    protected static ?string $maxHeight = '300px';
    protected int|string|array $columnSpan = 1;

    public function getHeading(): string
    {
        return __('Completed coupons');
    }

    protected function getData(): array
    {
        $query = Ticket::issuedToday()
            ->join('services', 'services.id', '=', 'tickets.service_id')
            ->select('services.abbreviation', DB::raw('count(*) as count'))
            ->where('tickets.status',TicketStatusEnum::STATUS_COMPLETED)
            ->groupBy('services.abbreviation')
            ->orderBy('count','desc')
            ->limit(10)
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
            'labels' => $query->pluck('abbreviation'),
        ];
    }
    protected function getType(): string
    {
        return 'bar';
    }
}
