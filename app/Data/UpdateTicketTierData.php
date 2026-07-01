<?php

namespace App\Data;

use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class UpdateTicketTierData extends Data
{
    public function __construct(
        public readonly string|Optional $name,
        public readonly string|null|Optional $description,
        public readonly int|Optional $price_cents,
        public readonly int|Optional $quantity,
        public readonly string|Optional $channel,
    ) {
    }

    /**
     * On update, the route-model-bound TicketTier is pushed into the
     * ValidationContext payload by the controller as `_ticket_tier_id`
     * and `_event_id` so the uniqueness rule can ignore the current row
     * while still scoping to the correct event.
     */
    public static function rules(ValidationContext $context): array
    {
        $ticketTierId = $context->payload['_ticket_tier_id'] ?? null;
        $eventId = $context->payload['_event_id'] ?? null;

        return [
            'name' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('ticket_tiers', 'name')
                    ->where(fn ($query) => $query->where('event_id', $eventId))
                    ->whereNull('deleted_at')
                    ->ignore($ticketTierId),
            ],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'price_cents' => ['sometimes', 'integer', 'min:0'],
            'quantity' => ['sometimes', 'integer', 'min:0'],
            'channel' => ['sometimes', 'string', 'in:online,offline,partner'],
        ];
    }

    public static function messages(): array
    {
        return [
            'name.unique' => __('ticket-tiers.validation.name_unique'),
        ];
    }
}
