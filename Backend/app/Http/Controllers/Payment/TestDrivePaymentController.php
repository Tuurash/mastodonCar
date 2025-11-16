<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\Shop\Payment;
use App\Models\Shop\TestDriveOrder;
use App\Services\AmarPayGateway;
use Illuminate\Http\Request;

class TestDrivePaymentController extends Controller
{
    public function makePayment(Request $request) {

        $orderNumber = decrypt($request->request_id);
		$order = TestDriveOrder::with('customer')->where('number', $orderNumber)->first();

        if($order->getPaymentStatusAtrribute() == 1) {
            return redirect()->away(env('APP_URL_FE').'/payment/fail?message=Transaction already completed');
        }

        if($order->payment_type == Payment::GATEWAY_SSL){

            //make ssl payment
            return redirect()->away(url( '/ssl-pay?request_id='.encrypt($order->number) ));

        } elseif($order->payment_type == Payment::GATEWAY_AMARPAY){

            //make amarpay payment
            $response = (new AmarPayGateway())->initTestDrivePayment($order);
            if(gettype($response) == 'string'){
                $payment = json_decode($response);
                if ($payment->result == 'true') {
                    return redirect()->away($payment->payment_url);
                }
            }

        }

        return redirect()->away(env('APP_URL_FE').'/payment/fail?message=Invalid Transaction');
    }
}
