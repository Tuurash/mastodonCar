<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TestDrive extends Model
{
    use HasFactory;

    protected $with = ['addons'];

    protected $table = 'shop_product_testdrives';

    /** @return array*/
    public function addons() {
        return $this->hasMany(TestDriveAddon::class, 'testdrive_id');
    }
}
