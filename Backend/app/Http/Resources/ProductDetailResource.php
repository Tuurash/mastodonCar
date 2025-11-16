<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductDetailResource extends JsonResource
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
            'description' => $this->description,
            'video_link' => $this->video_link,
            'qty' => $this->qty,
            'old_price' => $this->old_price,
            'price' => $this->price,
            'images' => $this->getMediaUrls(),
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'testdrives' => $this->testdrives
        ];
    }

    protected function getMediaUrls()
    {
        return $this->getMedia('product-images')->map(function ($media) {
            return $media->getUrl(); // Returns the full URL of each media item
        });
    }
}
