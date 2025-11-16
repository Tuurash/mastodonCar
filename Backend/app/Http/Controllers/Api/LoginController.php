<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\Shop\Customer;
use App\Models\User;
use Illuminate\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Laravel\Socialite\Facades\Socialite;

class LoginController extends Controller
{
    //use Authenticatable;
    /**
     * Login action
     */
    public function login(Request $request)
    {
        try {
            //push to mastodonbd.com server
            $response = Http::withHeader('APIKEY', env('MASTODON_API_KEY'))
                ->acceptJson()
                ->post(env('MASTODON_API_BASEURL').'/login', $request->all());

            //dd($response->json());

            if($response->status() == 200) {
                $resUser = $response->json()['user'];

                $customer = Customer::updateOrCreate([
                    'email' => $resUser['email'],
                    'phone' => $resUser['phone'],
                ], [
                    'name' => $resUser['name'],
                    'password' => $response->json()['password'],
                    'email_verified_at' => $resUser['email_verified_at'],
                    'phone_verified_at' => $resUser['email_verified_at']
                ]);
            }

        } catch (\Throwable $th) {
            //throw $th;
        }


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

        $customer = Customer::with('firstGalleryMedia')->orWhere(function($q) use($request){
            if($request->email != null)
                $q->where('email', $request->email);
            if($request->phone != null)
                $q->where('phone', $request->phone);
        })->first();
        //$customer->makeHidden('firstGalleryMedia');
        //return gettype(Auth::guard('customer'));
        if ($customer && Hash::check($request->password, $customer->password)) {

            $customer->makeHidden('firstGalleryMedia');

            $user = $customer;

            // Creating a token without scopes...
            $token = $user->createToken('Personal Access Token');

            return response()->json([
                'token' => $token->plainTextToken,
                'expired_at' => now()->addMinutes(config('sanctum.expiration') ?? 129600),
                'user' => $user
            ]);

            //dd('Logged In ');
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials'
            ], 200);
        }
        //dd($request->all());
        //return response()->json(['token' => 'ree v1', 'permissions'=>['customer']]);
    }


    //use Authenticatable;
    /**
     * Login action
     */
    public function socialLoginToken(Request $request)
    {
        /* $credentials = $request->validate([
            "email" => "required|email",
            "password" => "required",
        ]); */
        $validator = Validator::make($request->all(),
            [
                "provider" => "required",
                "access_token" => "required",
            ]
        );

        if ($validator->fails()) {
            return response()->json(['error'=>$validator->errors()], 401);
        }

        $provider = $request->provider;
        $access_token = $request->access_token;

        try {
            $socialUser = Socialite::driver($provider)->userFromToken($access_token);

            //dd($socialUser);

            if(!$socialUser || !$socialUser?->email) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ivalid credentials'
                ], 400);
            }

            $customer = Customer::where('provider', $provider)->where('email', $socialUser->email)->first();

			if(!$customer) {
				$customer = Customer::whereIn('provider', ['basic', 'email'])->where('email', $socialUser->email)->first();
			}

            if(!$customer) {
                if($provider=='google'){
                    $customer = Customer::create([
                        'name' => $socialUser->name,
                        'email' => $socialUser->email,
						'provider' => 'google',
                        'google_token' => $socialUser->token,
                        'google_refresh_token' => $socialUser->refreshToken ?? null,
                    ]);
                } elseif($provider=='facebook'){
                    $customer = Customer::create([
                        'name' => $socialUser->name,
                        'email' => $socialUser->email,
						'provider' => 'facebook',
                        'facebook_token' => $socialUser->token,
                        'facebook_refresh_token' => $socialUser->refreshToken ?? null,
                    ]);
                }
            }

            //return gettype(Auth::guard('customer'));
            if ($customer) {

                $user = $customer;

				//create profile
				 $customrer = Profile::updateOrCreate([
					'company_id' => $user->company_id,
					'customer_id' => $user->id,
					'provider' => $provider

				], [
				 	'contact' => $request->mobile,
					'avatar' => $socialUser->avatar
				]);

				if($provider=='google'){
					$user->google_token = $socialUser->token;
					$user->google_refresh_token = $socialUser->refreshToken;
				}

                if($request->has('device_token')){
                    $user->device_token = $request->device_token;
                }
				$user->save();

                // Creating a token without scopes...
                $token = $user->createToken('jwt')->accessToken;

                return response()->json(['token' => $token, 'user' => $user, 'socialUser' => $socialUser,  'permissions' => ['customer']]);

                //dd('Logged In ');
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Ivalid credentials'
                ], 400);
            }
        } catch (\Throwable $th) {
            //throw $th;
            dd($th);
            return response()->json([
                'success' => false,
                'message' => 'Ivalid credentials'
            ], 400);
        }


        //dd($request->all());
        //return response()->json(['token' => 'ree v1', 'permissions'=>['customer']]);
    }




    /**
     * Login action
     */
    public function logout(Request $request)
    {
        return response()->json(true);
    }

}
