<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use DB;
use Illuminate\Http\Request;
use App\Library\SslCommerz\SslCommerzNotification;
use App\Models\Shop\TestDriveOrder;
use App\Models\User;
use App\Notifications\TestDriveConfirmation;
use App\Services\OTP\Ajura;
use Filament\Notifications\Notification;

class SslCommerzPaymentController extends Controller
{
	public $frontendUrlRoot;
    public $forntendSuccessUrl;
    public $forntendFailedUrl;
    public $forntendCanceledUrl;
	public function __construct() {
		$this->frontendUrlRoot = env('APP_URL_FE');
		$this->forntendSuccessUrl = $this->frontendUrlRoot.'/payment/success';
		$this->forntendFailedUrl = $this->frontendUrlRoot.'/payment/fail';
		$this->forntendCanceledUrl = $this->frontendUrlRoot.'/payment/cancel';
	}

    public function exampleEasyCheckout()
    {
        return view('exampleEasycheckout');
    }

    public function exampleHostedCheckout()
    {
        return view('exampleHosted');
    }

    public function index(Request $request)
    {
		//dd(env('STORE_ID'), env('STORE_PASSWORD'));
        # Here you have to receive all the order data to initate the payment.
        # Let's say, your oder transaction informations are saving in a table called "orders"
        # In "orders" table, order unique identity is "transaction_id". "status" field contain status of the transaction, "amount" is the order amount to be paid and "currency" is for storing Site Currency which will be checked with paid currency.

        $orderId = decrypt($request->request_id);
		$order = TestDriveOrder::with('customer')->where('number', $orderId)->first();

        $post_data = array();
        $post_data['total_amount'] = $order->total_price; //'10'; # You cant not pay less than 10
        $post_data['currency'] = "BDT";
        //$post_data['tran_id'] = uniqid(); // tran_id must be unique
        $post_data['tran_id'] = $order->number;

        $customer_address = $order->customer?->addresses?->first();
        # CUSTOMER INFORMATION
        $post_data['cus_name'] = $order->name ?? env('APP_NAME');
        $post_data['cus_email'] = $order->email ?? 'customer@mail.com';
        $post_data['cus_add1'] = $customer_address?->street_address ?? 'Customer Address';
        $post_data['cus_add2'] = "";
        $post_data['cus_city'] = $customer_address?->city ?? 'Customer City';
        $post_data['cus_state'] = "";
        $post_data['cus_postcode'] = "";
        $post_data['cus_country'] = "Bangladesh";
        $post_data['cus_phone'] = $order->phone ?? '8801XXXXXXXXX';
        $post_data['cus_fax'] = "";

        # SHIPMENT INFORMATION
        $post_data['ship_name'] = $order->name ?? env('APP_NAME');
        $post_data['ship_add1'] = $customer_address?->street_address ?? 'Customer Address';
        $post_data['ship_add2'] = 'District';
        $post_data['ship_city'] = $customer_address?->city ?? 'Customer City';
        $post_data['ship_state'] = $customer_address?->city ?? 'Customer State';
        $post_data['ship_postcode'] = $customer_address?->zip ?? '1234';
        $post_data['ship_phone'] = "";
        $post_data['ship_country'] = "Bangladesh";

        $post_data['shipping_method'] = "NO";
        $post_data['product_name'] = "T-Shirt";
        $post_data['product_category'] = "Goods";
        $post_data['product_profile'] = "physical-goods";

        # OPTIONAL PARAMETERS
        //$post_data['value_a'] = "ref001";
        //$post_data['value_b'] = "ref002";
        //$post_data['value_c'] = "ref003";
        //$post_data['value_d'] = "ref004";

        #Before  going to initiate the payment order status need to insert or update as Pending.
        /* $update_product = $order->update([
            'payment_status' => 'Pending',
            'transaction_id' => $post_data['tran_id'],
            'currency' => $post_data['currency']
        ]); */

        $order->payment_status = 'Pending';
        $order->save();

        $sslc = new SslCommerzNotification();
        # initiate(Transaction Data , false: Redirect to SSLCOMMERZ gateway/ true: Show all the Payement gateway here )
        $payment_options = $sslc->makePayment($post_data, 'hosted');

        if (!is_array($payment_options) && gettype($payment_options)=='string') {
          	return redirect()->away($this->forntendFailedUrl.'?message='.$payment_options);
            //print_r($payment_options);
            //$payment_options = array();
        }

    }

    #UNUNED
    public function payViaAjax(Request $request)
    {

        # Here you have to receive all the order data to initate the payment.
        # Lets your oder trnsaction informations are saving in a table called "orders"
        # In orders table order uniq identity is "transaction_id","status" field contain status of the transaction, "amount" is the order amount to be paid and "currency" is for storing Site Currency which will be checked with paid currency.

        $post_data = array();
        $post_data['total_amount'] = '10'; # You cant not pay less than 10
        $post_data['currency'] = "BDT";
        $post_data['tran_id'] = uniqid(); // tran_id must be unique

        # CUSTOMER INFORMATION
        $post_data['cus_name'] = 'Customer Name';
        $post_data['cus_email'] = 'customer@mail.com';
        $post_data['cus_add1'] = 'Customer Address';
        $post_data['cus_add2'] = "";
        $post_data['cus_city'] = "";
        $post_data['cus_state'] = "";
        $post_data['cus_postcode'] = "";
        $post_data['cus_country'] = "Bangladesh";
        $post_data['cus_phone'] = '8801XXXXXXXXX';
        $post_data['cus_fax'] = "";

        # SHIPMENT INFORMATION
        $post_data['ship_name'] = "Store Test";
        $post_data['ship_add1'] = "Dhaka";
        $post_data['ship_add2'] = "Dhaka";
        $post_data['ship_city'] = "Dhaka";
        $post_data['ship_state'] = "Dhaka";
        $post_data['ship_postcode'] = "1000";
        $post_data['ship_phone'] = "";
        $post_data['ship_country'] = "Bangladesh";

        $post_data['shipping_method'] = "NO";
        $post_data['product_name'] = "Computer";
        $post_data['product_category'] = "Goods";
        $post_data['product_profile'] = "physical-goods";

        # OPTIONAL PARAMETERS
        $post_data['value_a'] = "ref001";
        $post_data['value_b'] = "ref002";
        $post_data['value_c'] = "ref003";
        $post_data['value_d'] = "ref004";


        #Before  going to initiate the payment order status need to update as Pending.
        $update_product = $order->update([
				'payment_gateway' => 'SSL',
                'payment_status' => 'Pending',
                'transaction_id' => $post_data['tran_id'],
                'currency' => $post_data['currency']
            ]);

        $sslc = new SslCommerzNotification();
        # initiate(Transaction Data , false: Redirect to SSLCOMMERZ gateway/ true: Show all the Payement gateway here )
        $payment_options = $sslc->makePayment($post_data, 'checkout', 'json');

        if (!is_array($payment_options)) {
            print_r($payment_options);
            $payment_options = array();
        }

    }

    public function success(Request $request)
    {

		echo '<Center style="margin-top: 20px;">';
        echo "Transaction is Successful";

        $tran_id = $request->input('tran_id');
        $amount = $request->input('amount');
        $currency = $request->input('currency');
		$card_type = $request->input('card_type');

        $sslc = new SslCommerzNotification();

        #Check order status in order tabel against the transaction id or order id.
        $order_details = TestDriveOrder::where('number', $tran_id)->first();

        if ($order_details->payment_status == 'Pending') {
            $validation = $sslc->orderValidate($request->all(), $tran_id, $amount);

            if ($validation == TRUE) {
                /*
                That means IPN did not work or IPN URL was not set in your merchant panel. Here you need to update order status
                in order table as Processing or Complete.
                Here you can also sent sms or email for successfull transaction to customer
                */

                    $order_details->payments()->create([
                        'reference' => $request->tran_id,
                        'provider' => 'SSL',
                        'method' => $card_type,
                        'amount' => $amount,
                        'currency' => $currency
                    ]);
                    $order_details->payment_status = 'Processing';
                    $order_details->save();

                echo "<br >Transaction is successfully Completed";
				//go to client
                return redirect()->away($this->forntendSuccessUrl.'?message=Payment completed successfully');
            } else {
                /*
                That means IPN did not work or IPN URL was not set in your merchant panel and Transation validation failed.
                Here you need to update order status as Failed in order table.
                */
                $order_details->payment_status = 'Failed';
                $order_details->save();

                echo "validation Fail";
            }
        } else if ($order_details->payment_status == 'Processing' || $order_details->payment_status == 'Complete') {
            /*
             That means through IPN Order status already updated. Now you can just show the customer that transaction is completed. No need to udate database.
             */
            echo "Transaction is successfully Completed";

			//go to client
            return redirect()->away($this->forntendSuccessUrl.'?message=Payment completed successfully');
        } else {
            #That means something wrong happened. You can redirect customer to your product page.
            echo "Invalid Transaction";
            return redirect()->away($this->forntendFailedUrl.'?message=Invalid Transaction');
        }
		echo '</Center>';

    }

    public function fail(Request $request)
    {
        $tran_id = $request->input('tran_id');

        $order_details = TestDriveOrder::where('number', $tran_id)->first();

        if ($order_details->payment_status == 'Pending') {

            $order_details->payment_status = 'Failed';
            $order_details->save();

            echo "Transaction is Falied";

			//go to client
            return redirect()->away($this->forntendFailedUrl.'?message=Payment failed');

        } else if ($order_details->payment_status == 'Processing' || $order_details->payment_status == 'Complete') {
            echo "Transaction is already Successful";

			//go to client
			//return redirect()->away($this->frontendUrlRoot);
            return redirect()->away($this->forntendFailedUrl.'?message=Transaction is already Successful');

        } else {
            echo "Transaction is Invalid";

			//go to client
            return redirect()->away($this->forntendFailedUrl.'?message=Invalid Transaction');
        }

    }

    public function cancel(Request $request)
    {
        $tran_id = $request->input('tran_id');

        $order_details = TestDriveOrder::where('number', $tran_id)->first();

        if ($order_details->payment_status == 'Pending') {

            $order_details->payment_status = 'Canceled';
            $order_details->save();

            echo "Transaction is Cancel";

			//go to client
            return redirect()->away($this->forntendCanceledUrl.'?message=Payment cancelled');

        } else if ($order_details->payment_status == 'Processing' || $order_details->payment_status == 'Complete') {
            echo "Transaction is already Successful";
			//go to client
			return redirect()->away($this->forntendFailedUrl.'?message=Transaction is already Successful');
        } else {
            echo "Transaction is Invalid";
			//go to client
            return redirect()->away($this->forntendFailedUrl.'?message=Invalid Transaction');
        }

    }

    public function ipn(Request $request)
    {
		echo '<center>';
        #Received all the payement information from the gateway
        if ($request->input('tran_id')) #Check transation id is posted or not.
        {

            $is_completed = false;
            $tran_id = $request->input('tran_id');

            #Check order status in order tabel against the transaction id or order id.
            $order_details = TestDriveOrder::where('number', $tran_id)->first();

            if ($order_details->payment_status == 'Pending') {
                $sslc = new SslCommerzNotification();
                $validation = $sslc->orderValidate($request->all(), $tran_id, $order_details->amount, $order_details->currency);
                if ($validation == TRUE) {
                    /*
                    That means IPN worked. Here you need to update order status
                    in order table as Processing or Complete.
                    Here you can also sent sms or email for successful transaction to customer
                    */

                    $order_details->payments()->create([
                        'reference' => $request->input('tran_id'),
                        'provider' => 'SSL',
                        'method' => $request->input('card_type'),
                        'amount' => $request->input('amount'),
                        'currency' => $request->input('currency')
                    ]);

                    $order_details->payment_status = 'Processing';
                    $order_details->save();

                    $is_completed = true;

                    echo "Transaction is successfully Completed";
                } else {
                    /*
                    That means IPN worked, but Transation validation failed.
                    Here you need to update order status as Failed in order table.
                    */
                    $order_details->payment_status = 'Failed';
                    $order_details->save();

                    echo "validation Fail";
                }

            } else if ($order_details->payment_status == 'Processing' || $order_details->payment_status == 'Complete') {

                #That means Order status already updated. No need to udate database.

                $is_completed = true;

                echo "Transaction is already successfully Completed";
            } else {
                #That means something wrong happened. You can redirect customer to your product page.

                echo "Invalid Transaction";
            }

            if($is_completed) {
                //Sending email message
                try {
                    //$user = $order_details->customer;
                    if ($order_details->email) {
                        $order_details->notify(new TestDriveConfirmation($order_details->number));
                    }

                    if ($order_details->phone) {
                        $message = config("app.name", "Mastodon ");
                        $message .= ' your test driver order Number: #' . $order_details->number;
                        $message .= ', Thank you!';
                        $smsResponse = (new Ajura())->send($order_details->phone, env('APP_NAME'), $message, null);
                    }
                } catch (\Throwable $th) {
                    //throw $th;
                }

                //Sending database notificatin to admin
                try {
                    $user = $order_details->customer;
                    $orderlink = route('filament.admin.resources.test-drive-orders.edit', $order_details->id);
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

        } else {
            echo "Invalid Data";
        }
		echo '</center>';
    }

}
