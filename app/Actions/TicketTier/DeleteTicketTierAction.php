<?php

namespace App\Actions\TicketTier;

use App\Models\TicketTier;

class DeleteTicketTierAction
{
    public function execute(TicketTier $ticketTier): void
    {
        $ticketTier->delete();
    }
}
