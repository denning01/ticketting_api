<?php

namespace App\Actions\TicketTier;

use App\Data\CreateTicketTierData;
use App\Models\TicketTier;

class CreateTicketTierAction
{
    public function execute(CreateTicketTierData $data): TicketTier
    {
        $tier = TicketTier::create($this->buildAttributes($data));

        return $tier->fresh();
    }

    private function buildAttributes(CreateTicketTierData $data): array
    {
        return [
            'event_id' => $data->event_id,
            'name' => $data->name,
            'description' => $data->description,
            'price_cents' => $data->price_cents,
            'quantity' => $data->quantity,
            'channel' => $data->channel,
            'status' => TicketTier::STATUS_DRAFT,
        ];
    }
}
