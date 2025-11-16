<?php

namespace App\Contracts;

use App\Models\Shop\TestDriveOrder;

interface PaymentGateway
{
    /**
     * Take App\Models\Shop\TestDriveOrder instance
     * @return url:string
    */
    public function initTestDrivePayment(TestDriveOrder $testDriveOrder);
}
