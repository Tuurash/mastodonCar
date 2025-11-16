<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OtpVerification;
use App\Models\Shop\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ResetPasswordController extends Controller
{
    /**
     * Reset password and login
     */
    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "email" => "nullable|email|required_if:phone,null",
            "phone" => "nullable|required_if:email,null",
            "code" => "required",
            "otp_id" => "required",
            "password" => "required|min:6"
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ], 400);
        }

        try {
            $verified = false;
            $customer = null;
            $otpVerification = OtpVerification::find($request->otp_id);

            if ($otpVerification && $otpVerification->type == 'reset_password' && Hash::check($request->code, $otpVerification->otp)) {

                $customer = Customer::find($otpVerification->user_id);
                $verified = true;

            } elseif( $request->otp_id == -1 && $request->email ) {
                //&& $request->user()->verification_code == $request->code
                $customer = Customer::where('email', $request->email)->where('pass_reset_code', $request->code)->first();
                if($customer != null) {
                    $customer->email_verified_at = now();
                    $customer->pass_reset_code = null;
                    $customer->save();
                    $verified = true;
                }
            }

            if($verified && $customer != null) {
                $customer->password = Hash::make($request->password);
                $customer->save();
                $token = $customer->createToken('Personal Access Token');

                return response()->json([
                    'success' => true,
                    'message' => "Successfully verified",
                    'token' => $token->plainTextToken,
                    'expired_at' => now()->addMinutes(config('sanctum.expiration') ?? 129600),
                    'user' => $customer
                ]);
            }
        } catch (\Throwable $th) {
            //throw $th;
        }



        return response()->json([
            'success' => false,
            'message' => "Can't verify otp code"
        ], 400);
    }
}
