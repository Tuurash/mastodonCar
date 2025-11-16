<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TestDriveOrderRequest;
use App\Http\Resources\TestDriveOrderResource;
use App\Models\Shop\TestDrive;
use App\Models\Shop\TestDriveAddon;
use App\Models\Shop\TestDriveOrder;
use App\Models\User;
use App\Notifications\OrderConfirmation;
use App\Notifications\TestDriveConfirmation;
use App\Services\AmarPayGateway;
use App\Services\OTP\Ajura;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TestDriveOrderController extends Controller
{
    protected $amarPayGateway;
    protected $frontendUrlRoot;

    public function __construct()
    {
        $this->amarPayGateway = new AmarPayGateway();
        $this->frontendUrlRoot = env('APP_URL_FE');
    }


    //List orders
    public function index()
    {
        $user = auth()->user();

        $testdriveOrders = TestDriveOrder::with(['testdrive' => function ($builder) {
            $builder->without('addons');
        }, 'product' => function ($builder) {
            $builder->with('media')->select('id', 'name', 'slug', 'sku', 'qty', 'old_price', 'price');
        }, 'addon'])
            ->select('id', 'number', 'name', 'nid', 'phone', 'email', 'order_date', 'start_time', 'duration', 'testdrive_price', 'extra_persons', 'price_per_person', 'price_per_meal', 'total_price', 'payment_type', 'payment_status', 'status', 'testdrive_id', 'shop_product_id', 'addon_id', 'created_at')
            ->where('shop_customer_id', $user->id)
            ->latest()
            ->simplePaginate();

        return TestDriveOrderResource::collection($testdriveOrders);
    }

    //Create new test drive order
    public function store(TestDriveOrderRequest $request)
    {
        $user = auth()->user();

        DB::beginTransaction();
        try {
            $testdrive = TestDrive::find($request->testdrive_id);
            $addon = TestDriveAddon::find($request->addon_id);

            $order = new TestDriveOrder();
            //$order->number = 'TD' . random_int(100000, 999999);
            $order->number = TestDriveOrder::generateUniqueOrderNum();
            $order->shop_customer_id = auth()->user()->id;
            $order->name = $request->name;
            $order->nid = $request->nid;
            $order->phone = $request->phone;
            $order->email = $request->email;

            $order->shop_product_id = $request->product_id;
            $order->order_date = $request->selected_date;
            $order->start_time = $request->start_time;
            $order->testdrive_id = $request->testdrive_id;
            //$order->package_date = $testdrive->package_date;
            $order->time_from = $testdrive->time_from;
            $order->time_to = $testdrive->time_to;
            $order->duration = $testdrive->duration;
            $order->testdrive_price = $request->testdrive_price;
            $order->payment_type = $request->payment_type;

            if ($addon) {
                $order->addon_id = $request->addon_id;
                $order->price_per_person = $addon->price_per_person;
                $order->price_per_meal = $addon->price_per_meal;
                $order->extra_persons = $request->extra_persons;
                $order->addon_total_price = $request->addon_total_price;
            }

            $order->total_price = $request->total_price;
            $order->currency = 'bdt';
            $order->notes = $request->notes ?? null;

            if ($order->save()) {

                //init payment
                $payment_url = '';
                if ($request->payment_type == 'AmarPay') {
                    $payment = json_decode($this->amarPayGateway->initTestDrivePayment($order));
                    if ($payment->result == 'true') {
                        $payment_url = $payment->payment_url;
                    }
                } else if ($request->payment_type) {
                    $payment_url = url( '/ssl-pay?request_id='.encrypt($order->number) );
                }


                //commit queries
                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Order placed successfully',
                    'payment_url' => $payment_url
                ]);
            }
        } catch (\Throwable $th) {
            DB::rollBack();
            //throw $th;
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed'
        ]);
    }


    /**
     * Amar pay webhok
     */
    public function amarPayWebhook(Request $request)
    {
        // /dd('Hi..');

        if ($request->type == 'success') {
            if ($request->status_code == 2) {
                $testdriveOrder = TestDriveOrder::where('number', $request->mer_txnid)->first();

                $testdriveOrder->payments()->create([
                    'reference' => $request->mer_txnid,
                    'provider' => 'AmarPay',
                    'method' => $request->card_type,
                    'amount' => $request->amount_original,
                    'currency' => $request->currency
                ]);
                $testdriveOrder->payment_status = 1;
                $testdriveOrder->save();


                //Sending email message
                try {
                    $user = $testdriveOrder->customer;
                    if ($user->email) {
                        $user->notify(new TestDriveConfirmation($testdriveOrder->number));
                    }

                    if ($user->phone) {
                        $message = config("app.name", "Mastodon ");
                        $message .= ' your test driver order Number: #' . $testdriveOrder->number;
                        $message .= ', Thank you!';
                        $smsResponse = (new Ajura())->send($user->phone, env('APP_NAME'), $message, null);
                    }
                } catch (\Throwable $th) {
                    //throw $th;
                }

                //Sending database notificatin to admin
                try {
                    $user = $testdriveOrder->customer;
                    $orderlink = route('filament.admin.resources.test-drive-orders.edit', $testdriveOrder->id);
                    $body = "<a href='$orderlink'>New test drive request by " . $user->name . ', Amount: ' . $request->amount_original . "</a>";
                    foreach (User::get(['id', 'name', 'email']) as $admin) {
                        Notification::make()
                            ->title($body)
                            ->sendToDatabase($admin);
                    }
                } catch (\Throwable $th) {
                    //throw $th;
                }
            }
            //go to client
            return redirect()->away($this->frontendUrlRoot . '/payment/success?message=Payment completed successfully');
        } else if ($request->type == 'cancel') {
            return redirect()->away($this->frontendUrlRoot . '/payment/cancel?message=Payment cancelled');
        }

        return redirect()->away($this->frontendUrlRoot . '/payment/fail?message=Payment failed');
    }
}
