<?php

namespace App\Http\Requests;

use App\Models\Shop\Discount;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class OrderStoreRequest extends FormRequest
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
            'subtotal' => 'required',
            'discount_amount' => 'nullable|required_with:coupon_code',
            'coupon_code' => ['nullable', 'required_with:discount_amount', function (string $attribute, mixed $value, Closure $fail) {

                $datetime = now()->format('Y-m-d H:i:s');
                $coupon = Discount::where('code', $value)
                ->where('is_active', 1)
                ->where('active_from', '<=', $datetime)
                ->where('expire_at', '>=', $datetime)
                ->select('id', 'title', 'amount', 'code')
                ->first();

                if ($coupon == null) {
                    $fail("The coupon code is invalid.");
                } else if($coupon?->amount != request()->discount_amount) {
                    $fail("The coupon code and amound are not matched.");
                }
            },],
            'total_price' => 'required',
            'items' => 'required|array',
            'address_id' => 'required'
        ];
    }
}
