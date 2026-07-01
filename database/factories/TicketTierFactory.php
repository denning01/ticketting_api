<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\TicketTier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketTier>
 */
class TicketTierFactory extends Factory
{
    protected $model = TicketTier::class;

    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'name' => ucwords(fake()->unique()->words(2, true)).' Tier',
            'description' => fake()->optional(0.7)->sentence(10),
            'price_cents' => fake()->numberBetween(1000, 50000),
            'quantity' => fake()->numberBetween(10, 500),
            'channel' => fake()->randomElement([
                TicketTier::CHANNEL_ONLINE,
                TicketTier::CHANNEL_OFFLINE,
                TicketTier::CHANNEL_PARTNER,
            ]),
            'status' => TicketTier::STATUS_DRAFT,
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TicketTier::STATUS_PUBLISHED,
            'published_at' => now()->subHours(rand(1, 48)),
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TicketTier::STATUS_DRAFT,
            'published_at' => null,
        ]);
    }

    public function online(): static
    {
        return $this->state(fn (array $attributes) => [
            'channel' => TicketTier::CHANNEL_ONLINE,
        ]);
    }

    public function offline(): static
    {
        return $this->state(fn (array $attributes) => [
            'channel' => TicketTier::CHANNEL_OFFLINE,
        ]);
    }

    public function partner(): static
    {
        return $this->state(fn (array $attributes) => [
            'channel' => TicketTier::CHANNEL_PARTNER,
        ]);
    }

    public function forEvent(Event $event): static
    {
        return $this->state(fn (array $attributes) => [
            'event_id' => $event->id,
        ]);
    }
}
