<?php

namespace App\Models;

use App\Models\Shop\Brand;
use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Squire\Models\Country;

class Address extends Model
{
    use HasFactory;

    protected $table = 'addresses';

    protected $appends = ['country_name'];

    /** @return MorphToMany<Customer> */
    public function customers(): MorphToMany
    {
        return $this->morphedByMany(Customer::class, 'addressable');
    }

    /** @return MorphToMany<Brand> */
    public function brands(): MorphToMany
    {
        return $this->morphedByMany(Brand::class, 'addressable');
    }

    public function getCountryNameAttribute() {
        return $this->country ? Country::where('id', $this->country)->first()?->name : null;
    }
}
