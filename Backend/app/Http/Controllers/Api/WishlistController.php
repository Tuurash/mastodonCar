<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerFavRequest;
use App\Models\Shop\CustomerFavorite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WishlistController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $baseurl = env('APP_URL');

      	$builder = DB::table('shop_customer_favs')
                ->leftJoin('shop_products', function($join){
                    $join->on('shop_products.id', '=', 'shop_customer_favs.product_id');
                })
          		->leftJoinSub(DB::table('media'), 'medias', function($join){
                    $join->on('shop_customer_favs.product_id', '=', 'medias.model_id');
                })
               	->leftJoin('media', function($join) {
                    $join->on('shop_customer_favs.product_id', '=', 'media.model_id');
                        $join->where('media.model_type', 'App\Models\Shop\Product');
                        $join->whereNotNull('media.model_id');
                })
                ->select(
                    DB::raw('DISTINCT(shop_customer_favs.id) as id'), 'shop_customer_favs.customer_id', 'shop_products.id as product_id', 'shop_products.fuel_type', 'shop_products.name', 'shop_products.slug',
                    'shop_products.sku', 'shop_products.old_price', 'shop_products.price', 'shop_products.fuel_type',
                    DB::raw("CONCAT('$baseurl', '/storage/', media.id, '/', media.file_name) as image" )
                )
                ->where('shop_customer_favs.customer_id', auth()->user()->id)
                ->whereNotNull('shop_products.id');


      $userid = auth()->user()->id;

        return response()->json([
            'success' => true,
            'data' => $builder->get()->unique('id')->values(),
          //'sql' => $builder->toSql()
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CustomerFavRequest $request)
    {
        $customerCart = CustomerFavorite::updateOrCreate(
            [
                'customer_id' => auth()->user()->id,
                'product_id' => $request->product_id,
            ],
            []
        );

        return response()->json([
            'success' => true
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        CustomerFavorite::destroy($id);

        return response()->json([
            'success' => true
        ]);
    }
}
