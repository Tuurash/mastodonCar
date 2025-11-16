<?php

namespace App\Filament\Widgets;

use App\Models\Shop\Customer;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class CustomersChart extends ChartWidget
{
    protected static ?string $heading = 'Total customers';

    protected static ?int $sort = 2;

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {

        $startDate = now()->startOfYear();
        $endDate = now();

        $monthsArr = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

        $newCustomers = Customer::where(function($q) use($startDate, $endDate){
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
            $item = $newCustomers->where('month', $month)->first();
            $labels[] = $item!=null ? $item->month : $month;
            $data[] = $item!=null ? $item->count_entity : 0;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Customers',
                    'data' => $data,
                    'fill' => 'start',
                ],
            ],
            'labels' => $labels,
        ];
    }
}
