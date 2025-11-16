<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TestDriveOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required',
            'nid' => 'nullable',
            'phone' => 'required',
            'email' => 'nullable|email',
            'product_id' => 'required|exists:shop_products,id',
            'testdrive_id' => 'required|exists:shop_product_testdrives,id',
            'testdrive_price' => 'required',
            'addon_id' => 'nullable|exists:shop_testdrive_addons,id',
            'total_price' => 'required'
        ];
    }
}
