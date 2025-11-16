<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OtpVerification;
use App\Models\Shop\Customer;
use App\Notifications\AppEmailPassResetNotification;
use App\Notifications\AppEmailVerificationNotification;
use App\Notifications\PasswordResetNotification;
use App\Services\OTP\Ajura;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class OtpVerificationController extends Controller
{
    public $smsService;
    public $smsServiceHurry;

    public function __construct()
    {
        //$this->smsService = new SmsService();
        //new SslWirelessSmsGateway()
        //$this->smsServiceHurry = new SmsService(new HurrySslWirelessSmsGateway());
    }

    /**
     * Return otp response
     *
     * @return array
     */
    public function sendOtpCode(Request $request)
    {
        /* $validator = Validator::make($request->all(), [
            "type" => "required",
            "phone" => "required|exists:shop_customers,phone",
        ], [
            'phone' => 'User not found'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ], 400);
        } */

        if ($request->type == 'phone_verification') {
            return $this->sendPhoneVerOtp($request);
        } else if ($request->type == 'reset_password') {
            return $this->sendResetPassOtp($request);
        } elseif ($request->type == 'email_verification') {
            return $this->sendEmailVerOtp($request);
        }

        if ($request->type == 'update_email') {
            //return $this->sendOtpCodeViaEmail( $request );
        }
    }


    /**
     * Sending phone verification otp
     */
    private function sendPhoneVerOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "type" => "required",
            "phone" => "required|exists:shop_customers,phone",
        ], [
            'phone' => 'User not found'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ], 400);
        }

        $customer = Customer::where('phone', $request->phone)->latest()->first();
        if ($customer == null) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 400);
        } elseif ($customer->phone_verified_at != null) {
            return response()->json([
                'success' => false,
                'message' => 'Phone already verified'
            ], 400);
        }

        try {
            $randOTP = rand(100001, 999999);
            $otpVerification = new OtpVerification();
            $otpVerification->type = $request->type;
            $otpVerification->phone = $request->phone;
            $otpVerification->otp = Hash::make($randOTP); //mt_rand(1111, 9999);
            $otpVerification->expired_at = now()->add(5, 'minute');
            $otpVerification->save();

            $message = config("app.name", "Mastodon ");
            $message .= ' your OTP verification code is ' . $randOTP . '. This code will expire in 3 minutes.';
            //$message .= ($request->signature ? '%0a'.$request->signature : '');

            $smsResponse = (new Ajura())->send($request->phone, env('APP_NAME'), $message, null);
            //$smsResponse = \App\Services\MobireachSmsGateway::sendMessage($request->phone, $message);
            // $smsResponse = $this->smsService->sendMessage([
            //     'to_mobile' => $request->phone,
            //     'message' => $message,
            // ]);

            $smsResponse = json_decode($smsResponse);

            if ($smsResponse->Text == 'ACCEPTD') {
                return response()->json([
                    'success' => true,
                    'id' => $otpVerification->id,
                    'code' => $randOTP,
                    //'sms_response' => $smsResponse
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed'
            ], 400);
        } catch (\Throwable $th) {
            //throw $th;
            return response()->json([
                'success' => false,
                'message' => $th->getMessage()
            ], 400);
        }
    }


    /**
     * Sending phone verification otp
     */
    private function sendEmailVerOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "type" => "required",
            "email" => "required|exists:shop_customers,email",
        ], [
            'email.exists' => 'User not found'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ], 400);
        }

        try {
            $customer = Customer::where('email', $request->email)->first();
            if ($customer == null) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 400);
            } elseif ($customer->email_verified_at != null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email already verified'
                ], 400);
            }
            $customer->verification_code = rand(100001, 999999);
            $customer->save();

            try {
                $customer->notify(new AppEmailVerificationNotification());
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 400);
            }

            return response()->json([
                'success' => true,
                'id' => -1,
                'code' => $customer->verification_code
                //'sms_response' => $smsResponse
            ]);
        } catch (\Throwable $th) {
            //throw $th;
            return response()->json([
                'success' => false,
                'message' => $th->getMessage()
            ], 400);
        }
    }


    /**
     * Sending reset password otp
     */
    private function sendResetPassOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "type" => "required",
            "email" => "nullable|email|required_if:phone,null",
            "phone" => "nullable|required_if:email,null",
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ], 400);
        }
        try {


            if ($request->phone) {

                $customer = Customer::where('phone', 'like', '%' . $request->phone)->first();
                if ($customer == null) {
                    return response()->json([
                        'success' => false,
                        'message' => 'User not found'
                    ], 400);
                }

                $randOTP = rand(100001, 999999);
                $otpVerification = new OtpVerification();
                $otpVerification->user_id = $customer->id;
                $otpVerification->type = $request->type;
                $otpVerification->phone = $request->phone;
                $otpVerification->otp = Hash::make($randOTP); //mt_rand(1111, 9999);
                $otpVerification->expired_at = now()->add(5, 'minute');
                $otpVerification->save();

                //$message = config("app.name", "Mastodon ");
                $message = 'Your password reset code is ' . $randOTP . '.';

                $smsResponse = (new Ajura())->send($request->phone, env('APP_NAME'), $message, null);
                $smsResponse = json_decode($smsResponse);

                if ($smsResponse->Text == 'ACCEPTD') {
                    return response()->json([
                        'success' => true,
                        'id' => $otpVerification->id,
                        'code' => $randOTP,
                        //'sms_response' => $smsResponse
                    ]);
                }
            } elseif ($request->email) {
                return $this->sendPassResetOtpMail($request);
            }



            return response()->json([
                'success' => false,
                'message' => 'Failed'
            ], 400);
        } catch (\Throwable $th) {
            //throw $th;
            return response()->json([
                'success' => false,
                'message' => $th->getMessage()
            ], 400);
        }
    }


    private function sendPassResetOtpMail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "type" => "required",
            "email" => "required|exists:shop_customers,email",
        ], [
            'email.exists' => 'User not found'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ], 400);
        }

        try {
            $customer = Customer::where('email', $request->email)->first();
            if ($customer == null) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 400);
            }
            $customer->pass_reset_code = rand(100001, 999999);
            $customer->save();

            try {
                $customer->notify(new PasswordResetNotification());
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 400);
            }

            return response()->json([
                'success' => true,
                'id' => -1,
                'code' => $customer->verification_code
                //'sms_response' => $smsResponse
            ]);
        } catch (\Throwable $th) {
            //throw $th;
            return response()->json([
                'success' => false,
                'message' => $th->getMessage()
            ], 400);
        }
    }


    /**
     * send otp code to email
     *
     * @return array
     */
    /* public function sendOtpCodeViaEmail(Request $request){
		$validator = Validator::make($request->all(), [
			"type" => "required",
			"email" => "required",
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'message' => $validator->errors()->first()
			], 400);
		}

		$user = auth()->guard('customer')->user();
		$countExistingUsers = Customer::where('id', '!=', $user->id)
			->where('provider', $user->provider)
			->where('email', $request->email)
			->count();

		if($countExistingUsers > 0){
			return response()->json([
				'success' => false,
				'message' => "Email already exists.",
			], 400);
		}

		$randOTP = rand(100001, 999999);
		$otpVerification = new OtpVerification();
		$otpVerification->type = $request->type;
		$otpVerification->phone = $request->email;
		$otpVerification->otp = Hash::make($randOTP);
		$otpVerification->expired_at = now()->add(2, 'minute');
		$otpVerification->save();

		$message = $randOTP.' is your '.config("app.company_name", "Oxygen");
		$message .= ' verification code. This code will expire in 3 minutes.';
		//$message .= ($request->signature ? '%0a'.$request->signature : '');

		//$smsResponse = \App\Services\MobireachSmsGateway::sendMessage($request->phone, $message);

		try{
			$user = auth()->guard('customer')->user();
			$customer = Customer::where('email', $request->email)->first();
			if($user != null){
				$subject = 'OTP verification';
				\Mail::to($request->email)->send(new \App\Mail\CustomerUpdateMailOtp($subject, $user->name, $message, $randOTP));
			}

		} catch(\Throwable $th){
			throw $th;
		}

		return response()->json([
			'success' => true,
			'id' => $otpVerification->id,
			'code' => $randOTP,
			'is_contact_exist' => boolval(Customer::where('email', $request->email)->first()),
			//'message' => $smsResponse['status'] ? 'Success' : $smsResponse['message'],
			//'sms_response' => $smsResponse
		]);
	} */


    /**
     * verify otp code
     *
     * @return array
     */
    public function verifyOtpCode(Request $request)
    {
        try {
            //push to mastodonbd.com server
            $request->merge(['password' => $request->user()->password]);
            $response = Http::withHeader('APIKEY', env('MASTODON_API_KEY'))
                ->acceptJson()
                ->post(env('MASTODON_API_BASEURL') . '/user-info', $request->all());

            //dd($response->json());

            if ($response->status() == 200) {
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

        try {
            $validator = Validator::make($request->all(), [
                "email" => "nullable|email|required_if:phone,null",
                "phone" => "nullable|required_if:email,null",
                "otp_id" => "required",
                "code" => "required",
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 400);
            }

            $verified = false;
            $otpVerification = OtpVerification::find($request->otp_id);

            if ($otpVerification && Hash::check($request->code, $otpVerification->otp)) {

                $request->user()->phone_verified_at = now();
                $request->user()->save();

                if ($request->user()?->id && $otpVerification->type == 'update_phone') {
                    $user = $request->user()->update(['phone' => $request->phone]);
                } elseif ($request->user()?->id && $otpVerification->type == 'update_email') {
                    $user = $request->user()->update(['email' => $request->phone]);
                }

                $verified = true;
            } elseif ($request->otp_id == -1 && $request->email && $request->user()->verification_code == $request->code) {
                $request->user()->email_verified_at = now();
                $request->user()->verification_code = null;
                $request->user()->save();
                $verified = true;
            }

            if ($verified) {

                try {
                    //push to mastodonbd.com server
                    $response = Http::withHeader('APIKEY', env('MASTODON_API_KEY'))
                        ->acceptJson()
                        ->post(env('MASTODON_API_BASEURL') . '/verify-otp', $request->all());

                    //dd($response->json());
                } catch (\Throwable $th) {
                    //throw $th;
                }

                return response()->json([
                    'success' => true,
                    'message' => "Successfully verified",
                    'user' => $request->user()
                ], 200);
            }

            return response()->json([
                'success' => false,
                'message' => "Can't verify otp code"
            ], 400);
        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => "Can't verify otp code",
                'err' => $th->getMessage()
            ], 400);
            //return $th;
        }
    }


    /**
     * verify otp code
     *
     * @return array
     */
    /* public function verifyOtpForLogin(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'phone' => "required",
                "otp_id" => "required",
                "code" => "required",
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 400);
            }

            $otpVerification = OtpVerification::find($request->otp_id);
            if ($otpVerification && Hash::check($request->code, $otpVerification->otp) ) {

                return response()->json([
                    'success' => true,
                    'message' => "Success",
                    'is_user' => boolval(Customer::where('mobile', $otpVerification->phone)->first())
                ], 200);
            }

            return response()->json([
                'success' => false,
                'message' => "Can't verify otp code"
            ], 400);
        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => "Can't verify otp code"
            ], 400);
            //return $th;
        }
    } */

    /**
     * Return otp login response response
     *
     * @return array
     */
    /* public function otpLogin(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                "otp_id" => "required",
                "code" => "required",
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 400);
            }

            $otpVerification = OtpVerification::find($request->otp_id);

            //invalid otp
            if (!Hash::check($request->code, $otpVerification->otp)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed'
                ], 400);
            }

            //check user
            if (!$user = Customer::where('mobile', $otpVerification->phone)->first()) {
                $user = new Customer();
                $user->company_id = 1;

                $user->mobile = $otpVerification->phone;
                $user->password = $otpVerification->otp;

                if ($user->save()) {
                    //fire register event
                    Profile::create([
                        'company_id' => $user->company_id,
                        'customer_id' => $user->id,
                        'contact' => $user->mobile,
                    ]);
                }
            }

            if ($user) {

                if($request->email)
                    $user->email = $request->email;

                if($request->name)
                    $user->name = $request->name;

                if($request->device_token)
                    $user->device_token = $request->device_token;

                if($request->nationality_code && $request->nationality_country) {
                    $nationality = Nationality::firstOrCreate(
                        ['code' => $request->nationality_code],
                        ['country' => $request->nationality_country],
                    );
                    $user->nationality_id = $nationality->id;
                }

                if($request->gender) {
                    $genderid = ConfigOption::where('key', 'gender')->where('value', $request->gender)->first()?->id;
                    $user->gender_id = $genderid;

                }

				$fileName = null;
				if ($request->file('image')) {
					try {
						$fileName = 'user_' . md5($user->id) . '.' . $request->file('image')->extension();
						$path = $request->file('image')->storeAs(
							'customers',
							$fileName,
							'public'
						);
						if ($path) {
							$user->image = $fileName;
							//$user->update(['image' => $fileName]);
						}
					} catch (\Throwable $th) {
						//throw $th;
					}
				}
				$user->save();

                //fire register event

                $otpVerification->user_id = $user->id;
                $otpVerification->status = 1;
                $otpVerification->save();

                $user->refresh(['profile', 'nationality']);
                $user->load('profile');

                return response()->json([
                    'token' => $user->createToken('jwt')->accessToken,
                    'user' => $user,
                    'permissions' => ['customer']
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Success'
            ]);
        } catch (\Throwable $th) {
            return $th;
        }
    } */


    /**
     * Return otp login response response
     *
     * @return array
     */
    /* public function otpLoginWOValidation(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                "phone_number" => "required",
                "name" => "required",
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 400);
            }

            //check user
            if (!$user = Customer::where('mobile', $request->phone_number)->first()) {
                $user = new Customer();
                $user->company_id = 1;
                $user->email = $request?->email;
                $user->name = $request?->name;
                $user->mobile = $request->phone_number;
                $user->password = Hash::make('9998');
                if ($user->save()) {
                    $user->refresh();
                    //fire register event
                    Profile::create([
                        'company_id' => $user->company_id,
                        'customer_id' => $user->id,
                        'contact' => $user->mobile,
                    ]);
                }
            }

            if ($user) {
                $user->name = $request->name;
                if($request->email) {
                    $user->email = $request->email;
                }
                $user->save();
                //fire register event

                $user->fresh('profile');

                return response()->json([
                    'token' => $user->createToken('jwt')->accessToken,
                    'user' => $user,
                    'permissions' => ['customer']
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Success'
            ]);
        } catch (\Throwable $th) {
            return $th;
        }
    } */
}
