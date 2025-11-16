<?php

use App\Http\Controllers\Api\TestDriveOrderController;
use App\Http\Controllers\Payment\SslCommerzPaymentController;
use App\Http\Controllers\Payment\TestDrivePaymentController;
use App\Http\Middleware\AmarPayBasicAuth;
use App\Livewire\Form;
use Illuminate\Support\Facades\Route;

\Illuminate\Support\Facades\Route::get('form', Form::class);

//Make Test drive Payment
Route::get('/test-drive-payment', [TestDrivePaymentController::class, 'makePayment'])->name('testDrivePayment');

Route::middleware(AmarPayBasicAuth::class)->group(function(){
    Route::match(['get', 'post'], 'testdrive/amarpay-webhook', [TestDriveOrderController::class, 'amarPayWebhook']);
});

// SSLCOMMERZ Start
//Route::get('/example1', [SslCommerzPaymentController::class, 'exampleEasyCheckout']);
//Route::get('/example2', [SslCommerzPaymentController::class, 'exampleHostedCheckout']);

Route::match(['get', 'post'], '/ssl-pay', [SslCommerzPaymentController::class, 'index']);
Route::post('/pay-via-ajax', [SslCommerzPaymentController::class, 'payViaAjax']);

Route::post('/success', [SslCommerzPaymentController::class, 'success']);
Route::post('/fail', [SslCommerzPaymentController::class, 'fail']);
Route::post('/cancel', [SslCommerzPaymentController::class, 'cancel']);

Route::post('/ipn', [SslCommerzPaymentController::class, 'ipn']);
//SSLCOMMERZ END
