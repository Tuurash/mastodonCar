<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderStoreRequest;
use App\Http\Resources\OrderResource;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\User;
use App\Notifications\OrderConfirmation;
use App\Services\OTP\Ajura;
use Filament\Actions\Action;
use Filament\Notifications\Actions\Action as ActionsAction;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{

    //List orders
    public function index()
    {

        $user = auth()->user();

        $orders = Order::with(['items' => function ($builder) {
            $builder->select('id', 'shop_order_id', 'shop_product_id', 'qty', 'unit_price')
                ->with('product:id,name,sku');
        }, 'customer' => function($builder){
            $builder->select('id', 'name', 'email', 'phone', 'gender', 'photo');
        }, 'address' => function($builder){
            $builder->select('id', 'addressable_type', 'addressable_id', 'country', 'state', 'city', 'zip', 'street');
        }])
            ->where('shop_customer_id', $user->id)
            ->latest()
            ->simplePaginate();

        return OrderResource::collection($orders);
    }

    //Create new order
    public function store(OrderStoreRequest $request)
    {

        $user = auth()->user();

        $selectedAdress = $user->addresses?->where('id', $request->address_id)->first();

        if (!$selectedAdress) {
            return response()->json([
                'success' => false,
                'message' => 'Address not found'
            ]);
        }

        //Begin
        DB::beginTransaction();

        try {
            $order = new Order();
            $order->shop_customer_id = $user->id;
            $order->number = 'OR' . random_int(100000, 999999);
            $order->subtotal = $request->subtotal;

            if( $request->discount_amount && $request->coupon_code ) {
                $order->discount_amount = $request->discount_amount;
                $order->coupon_code = $request->coupon_code;
            }

            $order->total_price = $request->total_price;
            $order->currency = 'bdt';
            $order->shipping_price = $request->shipping_charge ?? 10000;
            $order->shipping_method = $request->shipping_method;
            $order->notes = $request->notes;



            $saved = true;
            if ($order->save()) {

                $order->items()->createMany($request->items);

                $order->address()->create([
                    'street' => $selectedAdress->street,
                    'city' => $selectedAdress->city,
                    'state' =>  $selectedAdress->state,
                    'zip' => $selectedAdress->zip,
                    'country' => 'bd'
                ]);

                //Commit
                DB::commit();

                try {
                    if ($user->email) {
                        $user->notify(new OrderConfirmation($order->number));
                    }

                    if ($user->phone) {
                        $message = config("app.name", "Mastodon ");
                        $message .= ' your order Number: #' . $order->number;
                        $message .= ', Thank you!';
                        $smsResponse = (new Ajura())->send($user->phone, env('APP_NAME'), $message, null);
                    }
                } catch (\Throwable $th) {
                    //throw $th;
                }

                try {
                    $orderlink = route('filament.admin.resources.shop.orders.edit', $order->id);
                    $body = "<a href='$orderlink'>New order by ".$user->name.', Amount: '.$request->total_price."</a>";
                    foreach(User::get(['id', 'name', 'email']) as $admin) {
                        Notification::make()
                        ->title($body)
                        ->sendToDatabase($admin);
                    }
                } catch (\Throwable $th) {
                    //throw $th;
                }


                return response()->json([
                    'success' => true,
                    'message' => 'Order placed successfully'
                ]);
            }
        } catch (\Throwable $th) {
            throw $th;
        }

        //Rollback
        DB::rollBack();

        return response()->json([
            'success' => false,
            'message' => 'Failed'
        ]);
    }
}
