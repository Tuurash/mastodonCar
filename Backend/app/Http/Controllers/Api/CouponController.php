<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
//use App\Http\Resources\DiscountResourceApp;
use App\Models\Shop\Discount;
use App\Models\Shop\Product;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    /**
     * verify coupon code
     *
     * @return array
    */
    public function index(Request $request) {

        $datetime = now()->format('Y-m-d H:i:s');
        $data = Discount::where('active_from', '<=', $datetime)
            ->where('expire_at', '>=', $datetime)->where('is_active', 1)
            ->select('id', 'title', 'amount', 'code', 'active_from', 'expire_at')
            ->paginate(15);

        return response()->json($data);
    }

    /**
     * verify coupon code
     *
     * @return array
    */
    /* public function offers(Request $request) {

        $datetime = now()->format('Y-m-d H:i:s');
        $dataObject = Discount::where('active_from', '<=', $datetime)->where('expire_at', '>=', $datetime)->paginate(4);

        return response()->json([
            'count' => count($dataObject->items()),
            'firstItem' => $dataObject->firstItem(),
            'lastItem' => $dataObject->lastItem(),
            'currentPage' => $dataObject->currentPage(),
            'perPage' => $dataObject->perPage(),
            'lastPage' => $dataObject->lastPage(),
            'total' => $dataObject->total(),
            'data' => DiscountResourceApp::collection($dataObject->items())
        ]);
    } */

    /**
     * verify coupon code
     *
     * @return array
    */
    public function verify(Request $request) {
        $request->validate([
            'code' => 'required'
        ], $request->all());

		/* $payment_type = 9;
		if($request->payment_gateway == 'COD')
			$payment_type = 1;
		else if($request->payment_gateway == 'SSL')
			$payment_type = 2;

        $product_ids = [];
        foreach ($request->verified_response['data']['products'] as $key => $item) {
            array_push($product_ids, $item['product_id']);
        }
        //get all category ids of these products
        $products = Product::with('categories:id,name,parent')->whereIn('id', $product_ids)->get(['id', 'name', 'parent_id']);

        //select category ids
        $cat_product_id_maps = [];
        $category_ids = [0];
        foreach ($products as $key => $item) {
            foreach ($item->categories as $key => $cat) {
                $cat_product_id_maps[$cat->id][] = $item['id'];
                array_push($category_ids, $cat['id']);
                //$category_ids[$cat['id']] = $cat['id'];
            }
        }
        $category_ids = array_values(array_unique($category_ids));

        $datetime = now()->format('Y-m-d H:i:s');
        $coupon = Discount::where(function($q) use($request, $payment_type){
            $q->whereHas('payment_option', function($q) use($request){
                $q->where('code', $request->payment_gateway);
            });
            $q->orWhere('payment_option_id', 0);
            $q->orWhereNull('payment_option_id');
        })
        ->where(function($q) use($category_ids){
            $q->whereIn('category_id', $category_ids);
            $q->orWhereNull('category_id');
        })
        ->where('code', $request->code)
        ->where('active_from', '<=', $datetime)
        ->where('expire_at', '>=', $datetime)
        ->get(['id', 'name', 'amount', 'code', 'use_percentage', 'percentage', 'max_amount', 'code', 'min_order_qty', 'category_id', 'payment_option_id'])
        ->first(); */

        $datetime = now()->format('Y-m-d H:i:s');
        $coupon = Discount::where('code', $request->code)
        ->where('is_active', 1)
        ->where('active_from', '<=', $datetime)
        ->where('expire_at', '>=', $datetime)
        ->select('id', 'title', 'amount', 'code')
        ->first();

		if($coupon == null) {
            return response()->json([
                'success' => boolval($coupon),
                'message' => 'Invalid coupon code',
                'coupon' => $coupon,
            ], 400);
		}

        return response()->json([
            'success' => boolval($coupon),
            'coupon' => $coupon
        ]);
    }
}
