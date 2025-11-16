<?php

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Models\Shop\TestDriveOrder;

class AmarPayGateway implements PaymentGateway
{
    protected $baseurl;
    protected $storeid;
    protected $signaturekey;
    protected $webhook;

    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        $this->baseurl = env('AP_BASE_URL');
        $this->storeid = env('AP_STOREID');
        $this->signaturekey = env('AP_SIG_KEY');
        $this->webhook = url('testdrive/amarpay-webhook?secret='.env('AP_AUTH_SECRET'));
    }

    /**
     * Test drive payment
    */
    public function initTestDrivePayment(TestDriveOrder $testDriveOrder)
    {
        $curl = curl_init();

        curl_setopt_array($curl, array(
          CURLOPT_URL => $this->baseurl,
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 0,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => 'POST',
          CURLOPT_POSTFIELDS =>'{
            "store_id": "'.$this->storeid.'",
            "signature_key": "'.$this->signaturekey.'",
            "tran_id": "'.$testDriveOrder->number.'",
            "success_url": "'.$this->webhook.'&type=success'.'",
            "fail_url": "'.$this->webhook.'&type=fail'.'",
            "cancel_url": "'.$this->webhook.'&type=cancel'.'",
            "amount": "'.$testDriveOrder->total_price.'",
            "currency": "BDT",
            "desc": "Car Test Drive Payment",
            "cus_name": "'.$testDriveOrder->name.'",
            "cus_email": "'.$testDriveOrder->email.'",
            "cus_add1": "House B-158 Road 22",
            "cus_city": "Dhaka",
            "cus_state": "Dhaka",
            "cus_postcode": "1206",
            "cus_country": "Bangladesh",
            "cus_phone": "'.$testDriveOrder->phone.'",
            "type": "json"
        }',
          CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json'
          ),
        ));

        $response = curl_exec($curl);

        return $response;
    }
}
