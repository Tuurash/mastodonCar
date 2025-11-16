<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{

    //Get customer data
    public function me()
    {
        $user = auth()->user();
        $user->makeHidden('firstGalleryMedia');
        return response()->json([
            'success' => true,
            'data' => $user
        ]);
    }

    //Update
    public function update(ProfileUpdateRequest $request)
    {
        $user = auth()->user();

        if ($request->name)
            $user->name = $request->name;

        if ($request->email)
            $user->email = $request->email;

        if ($request->phone)
            $user->phone = $request->phone;

        if ($request->password && $request->confirm_password) {
            $user->password = Hash::make($request->password);
        }

        //Photo
        if ($request->file('photo')) {
            //$userImage = $record->sor()->firstOrCreate([]);
            $user->addMedia($request->file('photo'))->toMediaCollection('photo');
        }

        if ($user->save()) {
            return response()->json([
                'success' => true,
                'message' => 'Updated'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed'
        ]);
    }
}
