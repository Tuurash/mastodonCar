<?php

/*
|--------------------------------------------------------------------------
| Car Mastodonbd Routes
|--------------------------------------------------------------------------
|
| Here is where you can register admin routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

//Api
Route::group(['prefix' =>'car-mastodonbd', 'middleware' => function(Request $request, Closure $next){
    if($request->header('APIKEY') == env('MASTODON_API_KEY')) return $next($request);
    return response()->json(['success'=> false, 'message' => 'UnAuthorized', 'hedearkey'=>$request->header('APIKEY'), 'keyhere'=>env('MASTODON_API_KEY')], 400);
}], function(){
    Route::post('/signup-validation', function(Request $request){
        $validator = Validator::make($request->all(), [
            "name" => "required",
            "email" => [
                "email", "nullable", "required_if:phone,null",
                Rule::unique('users', 'email')->where('user_type', 'customer')
            ],
            "phone" => "nullable|required_if:email,null",//|unique:shop_customers
            "password" => "required",
        ]);

        if($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => ''
        ]);
    });



    //===================REGISTER============================
    Route::post('/register', function(Request $request){

        $validator = Validator::make($request->all(), [
            "name" => "required",
            "email" => [
                "email", "nullable", "required_if:phone,null",
                Rule::unique('users', 'email')->where('user_type', 'customer')
            ],
            "phone" => "nullable|required_if:email,null",//|unique:shop_customers
            "password" => "required",
        ]);

        if($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ], 400);
        }

        $user = new User();
        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone = $request->phone;
        $user->password = Hash::make($request->password);
        $user->device_token = 'car.mastodonbd.com';

        if($user->save()) {
            return response()->json([
                'success' => true,
                'message' => ''
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Registration failed'
            ], 400);
        }
    });

    //=====================LOGIN===================
    Route::post('/login', function(Request $request){

        $validator = Validator::make($request->all(),
            [
                "email" => "nullable|email|required_if:phone,null",
                "phone" => "nullable|required_if:email,null",
                "password" => "required",
            ]
        );

        if ($validator->fails()) {
            return response()->json(['error'=>$validator->errors()], 401);
        }

        $user = User::orWhere(function($q) use($request){
            if($request->email != null)
                $q->where('email', $request->email);
            if($request->phone != null)
                $q->where('phone', $request->phone);
        })->first();
        //$customer->makeHidden('firstGalleryMedia');
        //return gettype(Auth::guard('customer'));
        if ($user && Hash::check($request->password, $user->password)) {

            return response()->json([
                'success' => true,
                'user' => $user,
                'password' => $user->password
            ]);

            //dd('Logged In ');
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials'
            ], 400);
        }
    });


    //=====================USER INFO===================
    Route::post('/user-info', function(Request $request){

        $validator = Validator::make($request->all(),
            [
                "email" => "nullable|email|required_if:phone,null",
                "phone" => "nullable|required_if:email,null",
                "password" => "required",
            ]
        );

        if ($validator->fails()) {
            return response()->json(['error'=>$validator->errors()], 401);
        }

        $user = User::orWhere(function($q) use($request){
            if($request->email != null)
                $q->where('email', $request->email);
            if($request->phone != null)
                $q->where('phone', $request->phone);
        })->latest()->first();
        //$customer->makeHidden('firstGalleryMedia');
        //return gettype(Auth::guard('customer'));
        if ($user && $request->password == $user->password) {

            return response()->json([
                'success' => true,
                'user' => $user,
                'password' => $user->password
            ]);

        } else {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials'
            ], 400);
        }
    });


    //=====================USER INFO===================
    Route::post('/verify-otp', function(Request $request){

        $validator = Validator::make($request->all(),
            [
                "email" => "nullable|email|required_if:phone,null",
                "phone" => "nullable|required_if:email,null",
                "password" => "required",
            ]
        );

        if ($validator->fails()) {
            return response()->json(['error'=>$validator->errors()], 401);
        }

        $user = User::orWhere(function($q) use($request){
            if($request->email != null)
                $q->where('email', $request->email);
            if($request->phone != null)
                $q->where('phone', $request->phone);
        })->first();
        //$customer->makeHidden('firstGalleryMedia');
        //return gettype(Auth::guard('customer'));
        if ($user && $request->password == $user->password) {

            $user->email_verified_at = now();
            //$user->email_verified_at = now();
            $user->save();

            return response()->json([
                'success' => true,
                'user' => $user,
                'password' => $user->password
            ]);

        } else {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials'
            ], 400);
        }
    });

});
