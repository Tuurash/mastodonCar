<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shop\ShippingCharge;
use Illuminate\Http\Request;

class ShippingChargeController extends Controller
{
    public function show() {
        $shippingCharge = ShippingCharge::first();

        return response()->json([
            'success' => true,
            'message' => 'Success',
            'data' => [
                'inside_dhaka' => $shippingCharge?->inside_dhaka ?? 10000,
                'outside_dhaka' => $shippingCharge?->outside_dhaka ?? 50000,
            ]
        ]);
    }
}
