<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketTierResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_id' => $this->whenHas('event_id'),
            'name' => $this->whenHas('name'),
            'description' => $this->whenHas('description'),
            'price_cents' => $this->whenHas('price_cents'),
            'quantity' => $this->whenHas('quantity'),
            'channel' => $this->whenHas('channel'),
            'status' => $this->whenHas('status'),
            'published_at' => $this->whenHas('published_at', fn () => optional($this->published_at)->toAtomString()),
            'created_at' => $this->whenHas('created_at', fn () => optional($this->created_at)->toAtomString()),
            'updated_at' => $this->whenHas('updated_at', fn () => optional($this->updated_at)->toAtomString()),
            'deleted_at' => $this->whenHas('deleted_at', fn () => optional($this->deleted_at)->toAtomString()),
            'event' => $this->whenLoaded('event', fn () => [
                'id' => $this->event->id,
                'name' => $this->event->name,
                'slug' => $this->event->slug,
            ]),
        ];
    }
}
