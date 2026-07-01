<?php

use App\Models\Event;
use App\Models\TicketTier;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->admin = adminUser();
    $this->event = Event::factory()->create();
    $this->tier  = TicketTier::factory()->forEvent($this->event)->draft()->create();
});

test('admin can publish a draft ticket tier', function () {
    $response = $this->actingAs($this->admin)
        ->postJson("/api/ticket-tiers/{$this->tier->id}/publish");

    $response->assertStatus(200)
             ->assertJson([
                 'success' => true,
                 'message' => __('ticket-tiers.published'),
             ])
             ->assertJsonPath('data.status', 'published');

    $this->assertDatabaseHas('ticket_tiers', [
        'id'     => $this->tier->id,
        'status' => TicketTier::STATUS_PUBLISHED,
    ]);

    $this->tier->refresh();
    expect($this->tier->published_at)->not->toBeNull();
});

test('published_at is set to current timestamp on publish', function () {
    $before = now()->subSecond();

    $this->actingAs($this->admin)
        ->postJson("/api/ticket-tiers/{$this->tier->id}/publish")
        ->assertStatus(200);

    $this->tier->refresh();
    expect($this->tier->published_at->greaterThan($before))->toBeTrue();
});

test('cannot publish an already published tier', function () {
    $published = TicketTier::factory()->forEvent($this->event)->published()->create(['name' => 'Already Live']);

    $this->actingAs($this->admin)
        ->postJson("/api/ticket-tiers/{$published->id}/publish")
        ->assertStatus(422)
        ->assertJsonPath('errors.status.0', __('ticket-tiers.validation.already_published'));
});

test('viewer cannot publish a ticket tier', function () {
    $viewer = viewerUser();

    $this->actingAs($viewer)
        ->postJson("/api/ticket-tiers/{$this->tier->id}/publish")
        ->assertStatus(403);

    $this->assertDatabaseHas('ticket_tiers', [
        'id'     => $this->tier->id,
        'status' => TicketTier::STATUS_DRAFT,
    ]);
});

test('unauthenticated user cannot publish a ticket tier', function () {
    $this->postJson("/api/ticket-tiers/{$this->tier->id}/publish")
         ->assertStatus(401);
});
