<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shop\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class RegisterController extends Controller
{
    /**
     * Register customer action
     */
    public function registerCustomer(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "name" => "required",
            "email" => "email|nullable|required_if:phone,null|unique:shop_customers",
            "phone" => "nullable|required_if:email,null",//|unique:shop_customers
            "password" => "required",
        ]);

        if($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ], 400);
        }

        $data = $request->only('name', 'email', 'phone', 'password');

        //push to mastodonbd.com server
        $validationRes = Http::withHeader('APIKEY', env('MASTODON_API_KEY'))
            ->acceptJson()
            ->post(env('MASTODON_API_BASEURL').'/signup-validation', $data);

        if($validationRes->status() == 400) {
            return $validationRes->json();
        }

        //dd( $validationRes->json() );
        //return $validationRes->json();
        //return [0];


        //push to mastodonbd.com server
        $signupRes = Http::withHeader('APIKEY', env('MASTODON_API_KEY'))
            ->acceptJson()
            ->post(env('MASTODON_API_BASEURL').'/register', $data);

        if($signupRes->status() != 200 ){
            return response()->json([
                'success' => false,
                'message' => 'Registration failed'
            ], 400);
        }

        $data["password"] = Hash::make($data["password"]);

        if ($user = Customer::create($data)) {

            $user->refresh();

            // Creating a token without scopes...
            //$token = $user->createToken('jwt')->accessToken;
            $token = $user->createToken('Personal Access Token');

            return response()->json([
                'token' => $token->plainTextToken,
                'expired_at' => now()->addMinutes(config('sanctum.expiration') ?? 129600),
                'user' => $user
            ]);

            //dd('Logged In ');
        }
        return response()->json([
            'success' => false,
            'message' => 'Registration failed'
        ], 400);
    }
}
