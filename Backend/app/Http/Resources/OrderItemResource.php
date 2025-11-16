<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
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
            'shop_order_id' => $this->shop_order_id,
            'shop_product_id' => $this->shop_product_id,
            'qty' => $this->qty,
            'unit_price' => $this->unit_price,
            'product' => new HomeProductResource($this->product),
        ];
        //return parent::toArray($request);
    }
}
