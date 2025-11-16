<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerCartRequest;
use App\Models\Shop\CustomerCart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerCartController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $baseurl = env('APP_URL');

        return response()->json([
            'success' => true,
            'data' => DB::table('shop_customer_carts')
                ->join('shop_products', 'shop_products.id', '=', 'shop_customer_carts.product_id')
                ->leftJoin('media', function ($join) {
                    $join->on('media.model_id', '=', 'shop_products.id')
                        ->where('media.model_type', 'App\Models\Shop\Product')
                        ->where('media.collection_name', 'product-images');
                })
                ->select(
                    'shop_customer_carts.id',
                    'shop_customer_carts.product_id',
                    'shop_customer_carts.qty',
                    'shop_products.name',
                    'shop_products.slug',
                    'shop_products.sku',
                    'shop_products.old_price',
                    'shop_products.price',
                    DB::raw("CONCAT('$baseurl', '/storage/', media.id, '/', media.file_name) as image")
                )
                ->where('shop_customer_carts.customer_id', auth()->user()->id)
                ->get()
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
    public function store(CustomerCartRequest $request)
    {
        $customerCart = CustomerCart::updateOrCreate(
            [
                'customer_id' => auth()->user()->id,
                'product_id' => $request->product_id,
            ],
            [
                'qty' => $request->qty
            ]
        );

        return response()->json([
            'success' => true
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        try {
            $cart = CustomerCart::find($id);
            $cart->qty = $request->qty;
            $cart->save();

            return response()->json([
                'success' => true,
                'message' => 'Updated'
            ]);
        } catch (\Throwable $th) {
            //throw $th;
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed'
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        CustomerCart::destroy($id);

        return response()->json([
            'success' => true
        ]);
    }
}
