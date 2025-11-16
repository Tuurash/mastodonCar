<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shop_customer_id'=> $this->shop_customer_id,
            'number' => $this->number,
            'subtotal' => $this->subtotal,
            'coupon_code' => $this->coupon_code,
            'discount_amount' => $this->discount_amount,
            'total_price' => $this->total_price,
            'status' => $this->status,
            'currency' => $this->currency,
            'shipping_price' => $this->shipping_price,
            'shipping_method' => $this->shipping_method,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'items' => OrderItemResource::collection($this->items),
            'customer' => $this->customer,
            'address' => new AddressResource($this->address)
        ];
        //return parent::toArray($request);
    }
}
