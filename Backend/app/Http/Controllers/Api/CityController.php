<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shop\City;
use Illuminate\Http\Request;

class CityController extends Controller
{
    /**
     * Listing brands
    */
    public function index() {
        return response()->json([
            'success' => true,
            'data' => City::where('is_visible', true)->get(['id', 'name'])
        ]);
    }
}
