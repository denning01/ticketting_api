<?php

namespace App\Actions\TicketTier;

use App\Data\UpdateTicketTierData;
use App\Models\TicketTier;
use Spatie\LaravelData\Optional;

class UpdateTicketTierAction
{
    public function execute(TicketTier $ticketTier, UpdateTicketTierData $data): TicketTier
    {
        $ticketTier->update($this->buildAttributes($data));

        return $ticketTier->fresh();
    }

    private function buildAttributes(UpdateTicketTierData $data): array
    {
        $attributes = [];

        foreach (['name', 'description', 'price_cents', 'quantity', 'channel'] as $field) {
            $value = $data->{$field};

            if (! $value instanceof Optional) {
                $attributes[$field] = $value;
            }
        }

        return $attributes;
    }
}
