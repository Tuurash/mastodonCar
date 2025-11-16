<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HomeProductResource extends JsonResource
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
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'qty' => $this->qty,
            'old_price' => $this->old_price,
            'price' => $this->price,
            'deal_of_week' => $this->deal_of_week,
            'best_selling' => $this->best_selling,
            'image' => $this->media?->first()?->getFullUrl()
        ];
        //return parent::toArray($request);
    }
}
