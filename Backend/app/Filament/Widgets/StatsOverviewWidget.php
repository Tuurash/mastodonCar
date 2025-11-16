<?php

namespace App\Filament\Widgets;

use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use Carbon\Carbon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class StatsOverviewWidget extends BaseWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 0;

    protected function getStats(): array
    {
        //dd($this->filters['startDate'], $this->filters['endDate']);

        $startDate = (! is_null($this->filters['startDate'] ?? null) && !empty($this->filters['startDate']) )?
            Carbon::parse($this->filters['startDate']) :
            null;

        $endDate = (! is_null($this->filters['endDate'] ?? null) && !empty($this->filters['startDate'])) ?
            Carbon::parse($this->filters['endDate']) :
            now();

        $isBusinessCustomersOnly = $this->filters['businessCustomersOnly'] ?? null;
        $businessCustomerMultiplier = match (true) {
            boolval($isBusinessCustomersOnly) => 2 / 3,
            blank($isBusinessCustomersOnly) => 1,
            default => 1 / 3,
        };

        $diffInDays = $startDate ? $startDate->diffInDays($endDate) : 0;

        //$revenue = (int) (($startDate ? ($diffInDays * 137) : 192100) * $businessCustomerMultiplier);
        //$newCustomers = (int) (($startDate ? ($diffInDays * 7) : 1340) * $businessCustomerMultiplier);
        //$newOrders = (int) (($startDate ? ($diffInDays * 13) : 3543) * $businessCustomerMultiplier);

        $revenue = (int) Order::where(function($q) use($startDate, $endDate){
            if($startDate && $startDate != '') {
                $q->whereRaw("DATE_FORMAT(created_at, '%Y-%m-%d')>='$startDate'");
            }
            if($endDate && $endDate != '') {
                $q->whereRaw("DATE_FORMAT(created_at, '%Y-%m-%d')<='$endDate'");
            }
        })->sum('total_price');

        $newCustomers = Customer::where(function($q) use($startDate, $endDate){
            if($startDate && $startDate != '') {
                $q->whereRaw("DATE_FORMAT(created_at, '%Y-%m-%d')>='$startDate'");
            }
            if($endDate && $endDate != '') {
                $q->whereRaw("DATE_FORMAT(created_at, '%Y-%m-%d')<='$endDate'");
            }
        })->count();

        $newOrders = Order::where(function($q) use($startDate, $endDate){
            if($startDate && $startDate != '') {
                $q->whereRaw("DATE_FORMAT(created_at, '%Y-%m-%d')>='$startDate'");
            }
            if($endDate && $endDate != '') {
                $q->whereRaw("DATE_FORMAT(created_at, '%Y-%m-%d')<='$endDate'");
            }
        })->count();

        //dd($startDate, $endDate, $revenue);

        $formatNumber = function (int $number): string {
            if ($number < 1000) {
                return (string) Number::format($number, 0);
            }

            if ($number < 1000000) {
                return Number::format($number / 1000, 2) . 'k';
            }

            return Number::format($number / 1000000, 2) . 'm';
        };

        return [
            Stat::make('Revenue', 'BDT ' . $formatNumber($revenue))
                //->description('32k increase')
                //->descriptionIcon('heroicon-m-arrow-trending-up')
                //->chart([7, 2, 10, 3, 15, 4, 17])
                ->color('success'),
            Stat::make('New customers', $formatNumber($newCustomers))
                //->description('3% decrease')
                //->descriptionIcon('heroicon-m-arrow-trending-down')
                //->chart([17, 16, 14, 15, 14, 13, 12])
                ->color('danger'),
            Stat::make('New orders', $formatNumber($newOrders))
                //->description('7% increase')
                //->descriptionIcon('heroicon-m-arrow-trending-up')
                //->chart([15, 4, 10, 2, 12, 4, 12])
                ->color('success'),
        ];
    }
}
