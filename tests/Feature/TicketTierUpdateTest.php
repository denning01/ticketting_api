<?php

use App\Models\Event;
use App\Models\TicketTier;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->admin = adminUser();
    $this->event = Event::factory()->create();
    $this->tier  = TicketTier::factory()->forEvent($this->event)->create([
        'name'        => 'Standard',
        'price_cents' => 2000,
        'quantity'    => 100,
        'channel'     => 'online',
    ]);
});

test('admin can update a ticket tier', function () {
    $response = $this->actingAs($this->admin)
        ->patchJson("/api/ticket-tiers/{$this->tier->id}", [
            'price_cents' => 3500,
            'quantity'    => 80,
        ]);

    $response->assertStatus(200)
             ->assertJson([
                 'success' => true,
                 'message' => __('ticket-tiers.updated'),
             ])
             ->assertJsonPath('data.price_cents', 3500)
             ->assertJsonPath('data.quantity', 80);

    $this->assertDatabaseHas('ticket_tiers', [
        'id'          => $this->tier->id,
        'price_cents' => 3500,
        'quantity'    => 80,
    ]);
});

test('update is partial — omitted fields are unchanged', function () {
    $this->actingAs($this->admin)
        ->patchJson("/api/ticket-tiers/{$this->tier->id}", [
            'price_cents' => 9999,
        ])
        ->assertStatus(200);

    $this->assertDatabaseHas('ticket_tiers', [
        'id'          => $this->tier->id,
        'price_cents' => 9999,
        'name'        => 'Standard',   // unchanged
        'quantity'    => 100,          // unchanged
        'channel'     => 'online',     // unchanged
    ]);
});

test('admin can update the channel', function () {
    $this->actingAs($this->admin)
        ->patchJson("/api/ticket-tiers/{$this->tier->id}", [
            'channel' => 'partner',
        ])
        ->assertStatus(200)
        ->assertJsonPath('data.channel', 'partner');

    $this->assertDatabaseHas('ticket_tiers', [
        'id'      => $this->tier->id,
        'channel' => 'partner',
    ]);
});

test('update rejects invalid channel value', function () {
    $this->actingAs($this->admin)
        ->patchJson("/api/ticket-tiers/{$this->tier->id}", [
            'channel' => 'unknown',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['channel']);
});

test('viewer cannot update a ticket tier', function () {
    $viewer = viewerUser();

    $this->actingAs($viewer)
        ->patchJson("/api/ticket-tiers/{$this->tier->id}", [
            'price_cents' => 1,
        ])
        ->assertStatus(403);
});

test('returns 404 for a non-existent tier', function () {
    $this->actingAs($this->admin)
        ->patchJson('/api/ticket-tiers/999999', [
            'price_cents' => 1,
        ])
        ->assertStatus(404);
});
