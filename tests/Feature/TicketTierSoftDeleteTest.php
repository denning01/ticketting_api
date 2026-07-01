<?php

use App\Models\Event;
use App\Models\TicketTier;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->admin = adminUser();
    $this->event = Event::factory()->create();
    $this->tier  = TicketTier::factory()->forEvent($this->event)->create();
});

test('admin can soft delete a ticket tier', function () {
    $response = $this->actingAs($this->admin)
        ->deleteJson("/api/ticket-tiers/{$this->tier->id}");

    $response->assertStatus(200)
             ->assertJson([
                 'success' => true,
                 'message' => __('ticket-tiers.deleted'),
             ]);

    // Row remains in database with deleted_at set
    $this->assertSoftDeleted('ticket_tiers', [
        'id' => $this->tier->id,
    ]);
});

test('soft-deleted tier is excluded from index results', function () {
    $this->tier->delete();

    $response = $this->actingAs($this->admin)
        ->getJson('/api/ticket-tiers');

    $ids = collect($response->json('data'))->pluck('id');
    expect($ids)->not->toContain($this->tier->id);
});

test('soft-deleted tier is not accessible via show endpoint', function () {
    $this->tier->delete();

    $this->actingAs($this->admin)
        ->getJson("/api/ticket-tiers/{$this->tier->id}")
        ->assertStatus(404);
});

test('viewer cannot delete a ticket tier', function () {
    $viewer = viewerUser();

    $this->actingAs($viewer)
        ->deleteJson("/api/ticket-tiers/{$this->tier->id}")
        ->assertStatus(403);

    $this->assertDatabaseHas('ticket_tiers', [
        'id'         => $this->tier->id,
        'deleted_at' => null,
    ]);
});

test('unauthenticated user cannot delete a ticket tier', function () {
    $this->deleteJson("/api/ticket-tiers/{$this->tier->id}")
         ->assertStatus(401);

    $this->assertNotSoftDeleted('ticket_tiers', [
        'id' => $this->tier->id,
    ]);
});

test('deleted_at timestamp is populated after soft delete', function () {
    $before = now()->subSecond();

    $this->actingAs($this->admin)
        ->deleteJson("/api/ticket-tiers/{$this->tier->id}")
        ->assertStatus(200);

    $this->tier->refresh();
    expect($this->tier->deleted_at)->not->toBeNull();
    expect($this->tier->deleted_at->greaterThan($before))->toBeTrue();
});
