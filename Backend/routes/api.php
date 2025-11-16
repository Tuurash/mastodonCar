<?php

use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\CouponController;
use App\Http\Controllers\Api\CustomerAddressController;
use App\Http\Controllers\Api\CustomerCartController;
use App\Http\Controllers\Api\LoginController;
use App\Http\Controllers\Api\OfferController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OtpVerificationController;
use App\Http\Controllers\Api\ProductsController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\Api\ResetPasswordController;
use App\Http\Controllers\Api\ShippingChargeController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\TestDriveOrderController;
use App\Http\Controllers\Api\WishlistController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::post("/otp/send", [OtpVerificationController::class, 'sendOtpCode']);
Route::middleware('auth:sanctum')->post("/otp/verify", [OtpVerificationController::class, 'verifyOtpCode']);
Route::post("/otp/reset-password-login", [ResetPasswordController::class, 'resetPassword']);

Route::post("/register", [RegisterController::class, 'registerCustomer']);
Route::post("/login", [LoginController::class, 'login']);

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('shipping-charge', [ShippingChargeController::class, 'show']);

// auth routes
Route::middleware('auth:sanctum')->group(function(){

    Route::get('cart/items', [CustomerCartController::class, 'index']);
    Route::post('cart/store', [CustomerCartController::class, 'store']);
    Route::patch('cart/{id}/update', [CustomerCartController::class, 'update']);
    Route::delete('cart/{id}/delete', [CustomerCartController::class, 'destroy']);

    Route::get('favorites', [WishlistController::class, 'index']);
    Route::post('favorites/store', [WishlistController::class, 'store']);
    Route::delete('favorites/{id}/delete', [WishlistController::class, 'destroy']);

    Route::prefix('orders')->group(function(){
        Route::get('/', [OrderController::class, 'index']);
        Route::post('/', [OrderController::class, 'store']);
        //Route::delete('/{id}/delete', [CustomerAddressController::class, 'destroy']);
    });

    Route::prefix('profile')->group(function(){
        Route::post('/me', [ProfileController::class, 'me']);
        Route::post('/update', [ProfileController::class, 'update']);
    });

    Route::prefix('profile/addresses')->group(function(){
        Route::get('/', [CustomerAddressController::class, 'index']);
        Route::post('/create-or-update', [CustomerAddressController::class, 'createOrUpdate']);
        Route::delete('/{id}/delete', [CustomerAddressController::class, 'destroy']);
    });

    //==========Test Drive============
    Route::get('/testdrives', [TestDriveOrderController::class, 'index']);
    Route::post('/testdrives', [TestDriveOrderController::class, 'store']);
});

Route::get('/cities', [CityController::class, 'index']);

Route::get('/brands', [BrandController::class, 'index']);

//category
Route::get('/categories', [CategoryController::class, 'index']);

//Products
Route::get('/home-items', [ProductsController::class, 'homeItems']);

//Products search
Route::get('/items', [ProductsController::class, 'index']);

//Product by id
Route::get('/items/{slug}', [ProductsController::class, 'itemDetails']);

// Coupons
//coupons
Route::get('coupons', [CouponController::class, 'index']);
Route::post('coupons/verify', [CouponController::class, 'verify']);

// Offer
Route::get('/offers', [OfferController::class, 'index']);
Route::get('/offers/{slug}', [OfferController::class, 'findBySlug']);

//Subscription
Route::post('subscribe', [SubscriptionController::class, 'store']);
