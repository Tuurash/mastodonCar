<?php

namespace App\Filament\Widgets;

use App\Models\Shop\Order;
use Filament\Widgets\ChartWidget;

class OrdersChart extends ChartWidget
{
    protected static ?string $heading = 'Orders per month';

    protected static ?int $sort = 1;

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $startDate = now()->startOfYear();
        $endDate = now();

        //dd($startDate, $endDate);

        $monthsArr = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

        $newOrders = Order::where(function($q) use($startDate, $endDate){
            if($startDate && $startDate != '') {
                $q->where('created_at', '>=', $startDate);
            }
            if($endDate && $endDate != '') {
                $q->where('created_at', '<=', $endDate);
            }
        })
        ->selectRaw('count(id) as count_entity, DATE_FORMAT(created_at, "%b") as month')
        ->groupByRaw('DATE_FORMAT(created_at, "%b")')
        ->get();

        $labels = [];
        $data = [];

        foreach ($monthsArr as $month) {
            $item = $newOrders->where('month', $month)->first();
            $labels[] = $item!=null ? $item->month : $month;
            $data[] = $item!=null ? $item->count_entity : 0;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Orders',
                    'data' => $data,
                    'fill' => 'start',
                ],
            ],
            'labels' => $labels
        ];
    }
}
