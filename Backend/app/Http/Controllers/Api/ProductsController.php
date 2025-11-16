<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\HomeProductResource;
use App\Http\Resources\ProductDetailResource;
use App\Http\Resources\ProductResource;
use App\Models\Shop\Product;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ProductsController extends Controller
{

    /**
     * Listing and searching products
     *
     */
    public function index(Request $request)
    {

        $products = Product::where(function ($q) use ($request) {
            if ($request->has('city') && is_numeric($request->city)) {
                $q->whereHas('cities', function (Builder $builder) use ($request) {
                    $builder->where('shop_cities.id', $request->city);
                });
            }

            if ($request->has('brand') && is_numeric($request->brand)) {
                $q->where('shop_brand_id', $request->brand);
            }

            if ($request->has('category') && is_numeric($request->category)) {
                $q->whereHas('categories', function (Builder $builder) use ($request) {
                    $builder->where('shop_categories.id', $request->category);
                });
            }

            if ($request->has('fuelType') && strtolower($request->fuelType) != 'all') {
                $q->where('shop_products.fuel_type', $request->fuelType);
            }
        })
            ->orderBy('created_at', 'desc')
            ->get(['id', 'name', 'slug', 'sku', 'qty', 'old_price', 'price']);

        return ProductResource::collection($products);
    }

    /**
     * Listing home products
     */
    public function homeItems()
    {
        try {
            $deals_of_weeks = Product::where('is_visible', true)
                ->where('deal_of_week', 1)
                ->take(12)
                ->orderBy('created_at', 'desc')
                ->get(['id', 'name', 'slug', 'sku', 'qty', 'old_price', 'price', 'deal_of_week', 'best_selling']);
            /* if($deals_of_weeks->count() > 12) {
                $deals_of_weeks = $deals_of_weeks->random(12);
            } */

            $best_selling_items = Product::where('is_visible', true)
                ->orWhere('best_selling', 1)
                ->whereHas('orders')
                ->orderBy('best_selling', 'desc')
                ->orderBy('created_at', 'desc')
                //->orderByRaw('ISNULL(best_selling) ASC')
                ->take(12)
                ->get(['id', 'name', 'slug', 'sku', 'qty', 'old_price', 'price', 'deal_of_week', 'best_selling']);
            /* if($best_selling_items->count() > 12) {
                $best_selling_items = $best_selling_items->random(12);
            } */

            return response()->json([
                'success' => true,
                'deals_of_weeks' => HomeProductResource::collection($deals_of_weeks),
                'best_selling_items' => HomeProductResource::collection($best_selling_items),
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'success' => true,
                'deals_of_weeks' => [],
                'best_selling_items' => [],
            ]);
        }
    }

    /**
     * Item Details
     */
    public function itemDetails($slug)
    {
        $details = Product::with('testdrives')->where('is_visible', true)
            ->where('slug', $slug)->first();

        $relatedProducts = Product::get();

        return response()->json([
            'success' => $details ? true : false,
            'data' => $details ? new ProductDetailResource($details) : null,
            'related_products' => ProductResource::collection( $relatedProducts->count() > 8 ? $relatedProducts->random(8) : $relatedProducts)
        ]);
    }
}
