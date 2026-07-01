<?php

namespace App\Data;

use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class CreateTicketTierData extends Data
{
    public function __construct(
        public readonly int $event_id,
        public readonly string $name,
        public readonly ?string $description,
        public readonly int $price_cents,
        public readonly int $quantity,
        #[In(['online', 'offline', 'partner'])]
        public readonly string $channel,
    ) {
    }

    /**
     * Rules are dynamic because per-event name uniqueness depends on the
     * event_id submitted in the same payload (ValidationContext gives us
     * access to the full, currently-validating payload).
     */
    public static function rules(ValidationContext $context): array
    {
        $eventId = $context->payload['event_id'] ?? null;

        return [
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                \Illuminate\Validation\Rule::unique('ticket_tiers', 'name')
                    ->where(fn ($query) => $query->where('event_id', $eventId))
                    ->whereNull('deleted_at'),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'price_cents' => ['required', 'integer', 'min:0'],
            'quantity' => ['required', 'integer', 'min:0'],
            'channel' => ['required', 'string', 'in:online,offline,partner'],
        ];
    }

    public static function messages(): array
    {
        return [
            'name.unique' => __('ticket-tiers.validation.name_unique'),
            'event_id.exists' => __('ticket-tiers.validation.event_not_found'),
        ];
    }
}
