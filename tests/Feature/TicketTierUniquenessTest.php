<?php

use App\Models\Event;
use App\Models\TicketTier;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->admin  = adminUser();
    $this->eventA = Event::factory()->create(['name' => 'Event A', 'slug' => 'event-a']);
    $this->eventB = Event::factory()->create(['name' => 'Event B', 'slug' => 'event-b']);
});

test('cannot create two tiers with the same name within the same event', function () {
    TicketTier::factory()->forEvent($this->eventA)->create(['name' => 'VIP']);

    $this->actingAs($this->admin)
        ->postJson('/api/ticket-tiers', [
            'event_id'    => $this->eventA->id,
            'name'        => 'VIP',
            'price_cents' => 2000,
            'quantity'    => 50,
            'channel'     => 'online',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name']);

    $this->assertDatabaseCount('ticket_tiers', 1);
});

test('same tier name is allowed across different events', function () {
    TicketTier::factory()->forEvent($this->eventA)->create(['name' => 'VIP']);

    $this->actingAs($this->admin)
        ->postJson('/api/ticket-tiers', [
            'event_id'    => $this->eventB->id,
            'name'        => 'VIP',
            'price_cents' => 3000,
            'quantity'    => 30,
            'channel'     => 'online',
        ])
        ->assertStatus(201);

    $this->assertDatabaseCount('ticket_tiers', 2);
});

test('soft-deleted tier name can be reused within the same event', function () {
    $existing = TicketTier::factory()->forEvent($this->eventA)->create(['name' => 'Early Bird']);
    $existing->delete();

    $this->actingAs($this->admin)
        ->postJson('/api/ticket-tiers', [
            'event_id'    => $this->eventA->id,
            'name'        => 'Early Bird',
            'price_cents' => 1500,
            'quantity'    => 100,
            'channel'     => 'online',
        ])
        ->assertStatus(201);

    $this->assertDatabaseHas('ticket_tiers', [
        'name'       => 'Early Bird',
        'event_id'   => $this->eventA->id,
        'deleted_at' => null,
    ]);
});

test('update allows keeping the same name on the same tier', function () {
    $tier = TicketTier::factory()->forEvent($this->eventA)->create(['name' => 'Gold Pass']);

    $this->actingAs($this->admin)
        ->patchJson("/api/ticket-tiers/{$tier->id}", [
            'name' => 'Gold Pass',
        ])
        ->assertStatus(200);
});

test('update prevents changing name to another tier name in the same event', function () {
    TicketTier::factory()->forEvent($this->eventA)->create(['name' => 'Silver Pass']);
    $tier = TicketTier::factory()->forEvent($this->eventA)->create(['name' => 'Gold Pass']);

    $this->actingAs($this->admin)
        ->patchJson("/api/ticket-tiers/{$tier->id}", [
            'name' => 'Silver Pass',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name']);
});
