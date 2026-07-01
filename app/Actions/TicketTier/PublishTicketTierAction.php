<?php

namespace App\Actions\TicketTier;

use App\Models\TicketTier;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class PublishTicketTierAction
{
    public function execute(TicketTier $ticketTier): TicketTier
    {
        $this->guardAgainstAlreadyPublished($ticketTier);

        $ticketTier->update([
            'status' => TicketTier::STATUS_PUBLISHED,
            'published_at' => Carbon::now(),
        ]);

        return $ticketTier->fresh();
    }

    private function guardAgainstAlreadyPublished(TicketTier $ticketTier): void
    {
        if ($ticketTier->isPublished()) {
            throw ValidationException::withMessages([
                'status' => [__('ticket-tiers.validation.already_published')],
            ]);
        }
    }
}
