<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateOrUpdateAddress;
use App\Http\Resources\AddressResource;
use Illuminate\Http\Request;
use Squire\Models\Country;

class CustomerAddressController extends Controller
{

    //List of address
    public function index()
    {
        return response()->json([
            'success' => true,
            'data' => AddressResource::collection(auth()->user()->addresses)
        ]);
    }

    //Create or update
    public function createOrUpdate(CreateOrUpdateAddress $request)
    {

        $customer = auth()->user();

        //Country
        $inpCountry = $request->country ?? 'Bangladesh';
        $country = Country::where('name', $inpCountry)->first();
        if($country == null) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid country'
            ], 400);
        }
        //dd($country);

        $customer->addresses()->updateOrCreate(
            [
                'id' => $request->id
            ],
            [
                'street' => $request->street,
                'city' => $request->city,
                'state' =>  $request->state,
                'zip' => $request->zip,
                'phone' => $request->phone ?? null,
                'country' => $country->id
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Success'
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            //auth()->user()->addresses()->destroy($id);
            $deleted = auth()->user()->addresses?->where('id', $id)?->first()?->delete();

            if($deleted)
                return response()->json([
                    'success' => true
                ]);
        } catch (\Throwable $th) {
            throw $th;
        }

        return response()->json([
            'success' => false
        ]);
    }
}
