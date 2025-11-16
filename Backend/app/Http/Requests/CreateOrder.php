<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateOrder extends FormRequest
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
            'total_price' => 'required',
            'shipping_methos' => 'required',
            'notes' => 'required',
            'address_id' => 'required',
            'items.shop_product_id' => 'required',
            'items.qty' => 'required',
            'items.unit_price' => 'required',
        ];
    }
}
