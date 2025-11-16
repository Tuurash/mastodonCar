<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    /**
     * @var string
     */
    protected $table = 'shop_order_items';

    protected $hidden = ['created_at', 'updated_at'];

    public function product() {
        return $this->belongsTo(Product::class, 'shop_product_id');
    }
}
