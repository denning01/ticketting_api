<?php

use App\Models\Event;
use App\Models\TicketTier;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->admin = adminUser();
    $this->event = Event::factory()->create();

    TicketTier::factory()->forEvent($this->event)->online()->create(['name' => 'Online Tier A']);
    TicketTier::factory()->forEvent($this->event)->online()->create(['name' => 'Online Tier B']);
    TicketTier::factory()->forEvent($this->event)->offline()->create(['name' => 'Offline Tier']);
    TicketTier::factory()->forEvent($this->event)->partner()->create(['name' => 'Partner Tier']);
});

test('can filter ticket tiers by online channel', function () {
    $response = $this->actingAs($this->admin)
        ->getJson('/api/ticket-tiers?filter[channel]=online');

    $response->assertStatus(200);

    $names = collect($response->json('data'))->pluck('name');
    expect($names)->toContain('Online Tier A')
                  ->toContain('Online Tier B')
                  ->not->toContain('Offline Tier')
                  ->not->toContain('Partner Tier');
});

test('can filter ticket tiers by offline channel', function () {
    $response = $this->actingAs($this->admin)
        ->getJson('/api/ticket-tiers?filter[channel]=offline');

    $response->assertStatus(200);

    $data = $response->json('data');
    expect($data)->toHaveCount(1);
    expect($data[0]['name'])->toBe('Offline Tier');
});

test('can filter ticket tiers by partner channel', function () {
    $response = $this->actingAs($this->admin)
        ->getJson('/api/ticket-tiers?filter[channel]=partner');

    $response->assertStatus(200);

    $data = $response->json('data');
    expect($data)->toHaveCount(1);
    expect($data[0]['name'])->toBe('Partner Tier');
});

test('can filter ticket tiers by event_id', function () {
    $otherEvent = Event::factory()->create();
    TicketTier::factory()->forEvent($otherEvent)->online()->create(['name' => 'Other Event Tier']);

    $response = $this->actingAs($this->admin)
        ->getJson("/api/ticket-tiers?filter[event_id]={$this->event->id}");

    $response->assertStatus(200);

    $data = $response->json('data');
    expect($data)->toHaveCount(4);

    $names = collect($data)->pluck('name');
    expect($names)->not->toContain('Other Event Tier');
});

test('index without filters returns all tiers paginated', function () {
    $response = $this->actingAs($this->admin)
        ->getJson('/api/ticket-tiers?per_page=2');

    $response->assertStatus(200)
             ->assertJsonStructure([
                 'data',
                 'links',
                 'meta',
             ]);

    expect($response->json('data'))->toHaveCount(2);
});

test('can include event relationship', function () {
    $response = $this->actingAs($this->admin)
        ->getJson('/api/ticket-tiers?include=event');

    $response->assertStatus(200);

    $firstItem = $response->json('data.0');
    expect($firstItem)->toHaveKey('event');
    expect($firstItem['event'])->toHaveKey('id');
    expect($firstItem['event'])->toHaveKey('name');
});
