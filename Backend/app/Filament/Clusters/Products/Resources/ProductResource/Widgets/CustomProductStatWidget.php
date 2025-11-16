<?php
namespace App\Filament\Clusters\Products\Resources\ProductResource\Widgets;

use App\Filament\Clusters\Products\Resources\ProductResource\Pages\ListProducts;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\Widget;

class CustomProductStatWidget extends Widget
{
    use InteractsWithPageTable;

    protected static ?string $pollingInterval = null;

    protected function getTablePage(): string
    {
        return ListProducts::class;
    }

    protected static string $view = 'filament.widgets.product-cusotm-widget';

    public $stats; // Property to hold dynamic data

    protected function getColumns(): int
    {
        return 3;
    }

    public function mount()
    {
        // Fetch or calculate stats dynamically
        $this->stats = [
            [
                'label' => 'Total Products',
                'value' => $this->getPageTableQuery()->count(),
            ],
            [
                'label' => 'Product Inventory',
                'value' => $this->getPageTableQuery()->sum('qty'),
            ],
            [
                'label' => 'Average price',
                'value' => number_format($this->getPageTableQuery()->avg('price'), 0),
            ],
        ];
    }
}
