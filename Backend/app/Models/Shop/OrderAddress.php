<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Squire\Models\Country;

class OrderAddress extends Model
{
    use HasFactory;

    protected $table = 'shop_order_addresses';

    protected $appends = ['country_name'];

    /** @return MorphTo<Model,self> */
    public function addressable(): MorphTo
    {
        return $this->morphTo();
    }

    public function getCountryNameAttribute() {
        return $this->country ? Country::where('id', $this->country)->first()?->name : null;
    }
}
