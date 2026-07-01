<?php

use App\Models\Event;
use App\Models\TicketTier;
use App\Models\User;
use Illuminate\Testing\Fluent\AssertableJson;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->event = Event::factory()->create();
    $this->admin = adminUser();
});

// ─── Store / Create ───────────────────────────────────────────────────────────

test('authenticated admin can create a ticket tier', function () {
    $payload = [
        'event_id'    => $this->event->id,
        'name'        => 'General Admission',
        'description' => 'Standard entry tier.',
        'price_cents' => 5000,
        'quantity'    => 200,
        'channel'     => 'online',
    ];

    $response = $this->actingAs($this->admin)
        ->postJson('/api/ticket-tiers', $payload);

    $response->assertStatus(201)
        ->assertJson(fn (AssertableJson $json) =>
            $json->where('success', true)
                 ->where('message', __('ticket-tiers.created'))
                 ->has('data.id')
                 ->where('data.name', 'General Admission')
                 ->where('data.price_cents', 5000)
                 ->where('data.status', 'draft')
                 ->etc()
        );

    $this->assertDatabaseHas('ticket_tiers', [
        'event_id'    => $this->event->id,
        'name'        => 'General Admission',
        'price_cents' => 5000,
        'status'      => 'draft',
        'channel'     => 'online',
    ]);
});

test('new tier is always created in draft status regardless of payload', function () {
    $payload = [
        'event_id'    => $this->event->id,
        'name'        => 'Premium Tier',
        'price_cents' => 10000,
        'quantity'    => 50,
        'channel'     => 'offline',
    ];

    $response = $this->actingAs($this->admin)
        ->postJson('/api/ticket-tiers', $payload);

    $response->assertStatus(201);

    $this->assertDatabaseHas('ticket_tiers', [
        'name'   => 'Premium Tier',
        'status' => TicketTier::STATUS_DRAFT,
    ]);
});

test('viewer cannot create a ticket tier', function () {
    $viewer = viewerUser();

    $this->actingAs($viewer)
        ->postJson('/api/ticket-tiers', [
            'event_id'    => $this->event->id,
            'name'        => 'Unauthorized Tier',
            'price_cents' => 1000,
            'quantity'    => 10,
            'channel'     => 'online',
        ])
        ->assertStatus(403);
});

test('unauthenticated user cannot create a ticket tier', function () {
    $this->postJson('/api/ticket-tiers', [
        'event_id'    => $this->event->id,
        'name'        => 'Ghost Tier',
        'price_cents' => 1000,
        'quantity'    => 10,
        'channel'     => 'online',
    ])->assertStatus(401);
});

test('store validates required fields', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/ticket-tiers', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['event_id', 'name', 'price_cents', 'quantity', 'channel']);
});

test('store rejects invalid channel value', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/ticket-tiers', [
            'event_id'    => $this->event->id,
            'name'        => 'Bad Channel Tier',
            'price_cents' => 500,
            'quantity'    => 20,
            'channel'     => 'invalid_channel',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['channel']);
});

test('store rejects non-existent event_id', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/ticket-tiers', [
            'event_id'    => 99999,
            'name'        => 'No Event Tier',
            'price_cents' => 500,
            'quantity'    => 20,
            'channel'     => 'online',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['event_id']);
});
