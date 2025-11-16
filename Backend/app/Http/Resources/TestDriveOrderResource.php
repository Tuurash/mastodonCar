<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TestDriveOrderResource extends JsonResource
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
            'number' => $this->number,
            'name' => $this->name,
            'nid' => $this->nid,
            'phone' => $this->phone,
            'email' => $this->email,
            'order_date' => $this->order_date,
            'start_time' => $this->start_time,
            'duration' => $this->duration,
            'testdrive_price' => $this->testdrive_price,
            'extra_persons' => $this->extra_persons,
            'price_per_person' => $this->price_per_person,
            'price_per_meal' => $this->price_per_meal,
            'total_price' => $this->total_price,
            'payment_type' => $this->payment_type,
            'payment_status' => $this->getPaymentStatusAtrribute($this->payment_status),
          	'payment_url' => $this->paymentLink(),
            'status' => $this->status,
            'created_at' => $this->created_at,
            'total_price' => $this->total_price,
            'testdrive' => $this->testdrive,
            'addon' => $this->addon,
            'product' => new HomeProductResource($this->product),
        ];
        //return parent::toArray($request);
    }
}
