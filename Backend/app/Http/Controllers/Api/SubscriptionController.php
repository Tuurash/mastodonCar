<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SubscriptionController extends Controller
{
    public function store(Request $request) {
        $validator = Validator::make($request->all(), [
            'email' => 'required|unique:subscribers,email'
        ]);

        if($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ], 400);
        }

        $subscriber = new Subscriber;
        $subscriber->email = $request->email;
        $subscriber->save();

        return response()->json([
            'success' => true,
            'message' => 'Successfully added'
        ]);

    }
}
