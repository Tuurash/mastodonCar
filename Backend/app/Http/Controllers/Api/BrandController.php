<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BrandResource;
use App\Models\Shop\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BrandController extends Controller
{
    /**
     * Listing brands
     */
    public function index(Request $request)
    {

        $baseurl = env('APP_URL');

        $brands = [];
        if ($request->has('city') && is_numeric($request->city)) {
            $brands = DB::table('shop_city_product')
                ->join('shop_products', function ($join) use ($request) {
                    $join->on('shop_city_product.shop_product_id', '=', 'shop_products.id')
                        ->where('shop_city_product.shop_city_id', $request->city);
                })
                ->join('shop_brands', function ($join) {
                    $join->on('shop_brands.id', '=', 'shop_products.shop_brand_id')
                        ->where('shop_brands.is_visible', true);
                })
                ->leftJoin('media', function ($join) {
                    $join->on('media.model_id', '=', 'shop_brands.id')
                        ->where('media.model_type', 'App\Models\Shop\Brand')
                        ->where('media.collection_name', 'brand-image');
                })
                ->select(
                    DB::raw('DISTINCT(shop_brands.id)'),
                    'shop_brands.name',
                    DB::raw("CONCAT('$baseurl', '/storage/', media.id, '/', media.file_name) as image")
                )
                ->get();

            return response()->json([
                'success' => true,
                'data' => $brands
            ]);
        } else {
            $brands = BrandResource::collection(Brand::where('is_visible', true)->get());
            return response()->json([
                'success' => true,
                'data' => BrandResource::collection($brands)
            ]);
        }
    }
}
