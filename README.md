# Ticket Tier API

A production-grade Laravel 10 REST API for managing **Ticket Tiers** — the pricing and capacity configurations attached to ticketed events. Built as a take-home assessment demonstrating senior engineering practices: strict layered architecture, Spatie ecosystem integration, policy-backed authorization, and comprehensive Pest test coverage.

---

## Table of Contents

1. [Project Overview](#project-overview)
2. [Architecture](#architecture)
3. [Permission Model](#permission-model)
4. [Assumptions](#assumptions)
5. [Installation](#installation)
6. [Running Tests](#running-tests)
7. [API Endpoints](#api-endpoints)
8. [Postman Collection](#postman-collection)
9. [Design Decisions](#design-decisions)
10. [Tradeoffs](#tradeoffs)

---

## Project Overview

### Business Purpose

Events can sell tickets across multiple **channels** (online, offline, partner). Each event has one or more **Ticket Tiers** representing a distinct pricing band (e.g., "Early Bird", "VIP", "General Admission"). A tier starts as `draft` and must be explicitly **published** before it goes live. Once published, the `published_at` timestamp is locked.

### Key Business Rules

| Rule | Implementation |
|------|---------------|
| Tier name must be unique **per event** | DB composite unique index + Data validation |
| Soft-deleted names **can be reused** | `whereNull('deleted_at')` in validation rule |
| New tiers always start as `draft` | `CreateTicketTierAction` hardcodes `status = draft` |
| Publish is a one-way transition | `PublishTicketTierAction` guards against double-publish |
| Channel drives sales route: `online/offline/partner` | Enum column + `AllowedFilter::callback` |

---

## Architecture

### Request → Response Flow

```
HTTP Request
     │
     ▼
Route (routes/api.php)               — auth:sanctum middleware
     │
     ▼
TicketTierController                 — calls authorize() FIRST, no business logic
     │
     ├─► Policy (TicketTierPolicy)   — hasPermissionTo() checks
     │
     ▼
Data Class (CreateTicketTierData     — Spatie Laravel Data v4
            UpdateTicketTierData)    — ValidationContext rules(), Optional fields
     │
     ▼
DB::transaction()
     │
     ▼
Action Class (CreateTicketTierAction — single execute() method owns ALL write logic
              UpdateTicketTierAction
              PublishTicketTierAction
              DeleteTicketTierAction)
     │
     ▼
Eloquent Model (TicketTier)          — fillable, casts, scopes, SoftDeletes
     │
     ▼
Resource (TicketTierResource)        — whenHas(), whenLoaded(), no logic
     │
     ▼
ResponseEnvelope                     — { success, message, data } on writes
     │
     ▼
HTTP Response (JSON)
```

### Folder Structure

```
app/
├── Actions/
│   └── TicketTier/
│       ├── CreateTicketTierAction.php   — owns create logic
│       ├── UpdateTicketTierAction.php   — owns update logic
│       ├── PublishTicketTierAction.php  — owns publish logic
│       └── DeleteTicketTierAction.php   — owns soft-delete logic
├── Data/
│   ├── CreateTicketTierData.php         — Spatie Data v4 DTO + validation
│   └── UpdateTicketTierData.php         — Optional fields for partial update
├── Exceptions/
│   └── Handler.php                      — JSON error normalisation for API routes
├── Http/
│   ├── Controllers/Api/
│   │   └── TicketTierController.php     — thin; authorize → validate → action → resource
│   ├── Kernel.php
│   ├── Middleware/                      — standard Laravel middleware stubs
│   └── Resources/
│       ├── ResponseEnvelope.php         — reusable { success, message, data } wrapper
│       └── TicketTierResource.php       — whenHas / whenLoaded API shape
├── Models/
│   ├── Event.php
│   ├── TicketTier.php                   — SoftDeletes, casts, scopes, constants
│   └── User.php                         — HasRoles (Spatie Permission)
├── Policies/
│   └── TicketTierPolicy.php             — hasPermissionTo() for all 5 abilities
└── Providers/
    ├── AppServiceProvider.php
    ├── AuthServiceProvider.php          — registers TicketTierPolicy
    ├── EventServiceProvider.php
    └── RouteServiceProvider.php

database/
├── factories/
│   ├── EventFactory.php
│   ├── TicketTierFactory.php            — states: published, draft, online, offline, partner
│   └── UserFactory.php
├── migrations/
│   ├── 2014_10_12_000000_create_users_table.php
│   ├── 2024_01_01_000000_create_permission_tables.php
│   ├── 2024_01_01_000001_create_events_table.php
│   └── 2024_01_01_000002_create_ticket_tiers_table.php
└── seeders/
    ├── DatabaseSeeder.php               — admin + viewer users + sample data
    └── PermissionSeeder.php             — creates permissions and roles

tests/
├── Feature/
│   ├── TicketTierStoreTest.php          — create, validation, auth
│   ├── TicketTierUniquenessTest.php     — per-event name uniqueness (5 scenarios)
│   ├── TicketTierFilterTest.php         — channel/event_id filtering, include, paginate
│   ├── TicketTierPublishTest.php        — publish flow, idempotency guard
│   ├── TicketTierSoftDeleteTest.php     — soft-delete, exclusion from queries
│   └── TicketTierUpdateTest.php         — partial update, 404, auth
├── CreatesApplication.php
├── Pest.php                             — global helpers: adminUser(), viewerUser()
└── TestCase.php                         — RefreshDatabase + PermissionSeeder in setUp
```

### Layer Responsibilities

| Layer | Responsibility |
|-------|---------------|
| **Controller** | authorize → validate → delegate → respond. Zero business logic. |
| **Data Class** | Input shape, strong typing, `ValidationContext` rules for dynamic uniqueness. |
| **Action** | The only place models are written. One `execute()` method per action. |
| **Model** | Database mapping, casts, scopes, relationship definitions. |
| **Resource** | Output shape. `whenHas` / `whenLoaded` guard absent attributes. |
| **ResponseEnvelope** | Consistent `{success, message, data}` for all mutating responses. |
| **Policy** | `hasPermissionTo()` checks per ability. Registered in `AuthServiceProvider`. |

---

## Permission Model

All permissions are managed by **spatie/laravel-permission v6** and seeded by `PermissionSeeder`.

| Permission | Abilities |
|-----------|-----------|
| `tickettier.view` | `index`, `show` |
| `tickettier.create` | `store` |
| `tickettier.update` | `update` |
| `tickettier.delete` | `destroy` |
| `tickettier.publish` | `publish` |

### Seeded Roles

| Role | Permissions |
|------|------------|
| `admin` | All five permissions |
| `viewer` | `tickettier.view` only |

### Seeded Users (for local development)

| Email | Password | Role |
|-------|----------|------|
| admin@example.com | password | admin |
| viewer@example.com | password | viewer |

---

## Assumptions

1. **Authentication via Sanctum tokens** — The assessment did not specify an auth mechanism. Sanctum was chosen as Laravel's canonical API authentication package. Token issuance is out of scope; tests use `actingAs()`.

2. **`event_id` on create is client-provided** — The assessment implies tiers belong to events. The `event_id` is part of `CreateTicketTierData` and validated with `exists:events,id`.

3. **`status` is server-controlled** — Clients cannot submit a `status` field. New tiers are always `draft`; the only state transition is via the dedicated `POST /publish` endpoint.

4. **Publish is one-way** — A published tier cannot be reverted to draft. Attempting to publish again returns `422`. Unpublish was not specified.

5. **Soft-deleted names can be recycled** — The uniqueness rule includes `whereNull('deleted_at')` so that a deleted tier's name can be reused within the same event.

6. **`per_page` query parameter** — Maximum not enforced at framework level. A production deployment would cap this (e.g., 100) to prevent abuse.

7. **Guard name is `web`** — The `User` model and all permissions use the `web` guard. For a pure API deployment, this is fine when using Sanctum. Switching to a dedicated `api` guard would require re-seeding permissions with `guard_name = api`.

8. **`deleted_at` in `TicketTierResource`** — Included for completeness (useful for admin tools). It will be `null` on normal responses since deleted records return 404.

---

## Installation

### Prerequisites

- PHP 8.1+
- Composer 2+
- MySQL 8+ (or SQLite for local/testing)

### Steps

```bash
# 1. Clone the repository
git clone https://github.com/your-org/ticket-tier-api.git
cd ticket-tier-api

# 2. Install PHP dependencies
composer install

# 3. Copy environment file and configure
cp .env.example .env
# Edit .env — set DB_DATABASE, DB_USERNAME, DB_PASSWORD

# 4. Generate application key
php artisan key:generate

# 5. Run migrations
php artisan migrate

# 6. Seed permissions, roles, and sample data
php artisan db:seed

# 7. Create a Sanctum token for the admin user (run in Tinker)
php artisan tinker
>>> $user = \App\Models\User::where('email', 'admin@example.com')->first();
>>> echo $user->createToken('postman')->plainTextToken;
# Copy the token for use in API requests

# 8. Start the development server
php artisan serve
```

---

## Running Tests

The test suite uses **Pest v2** with SQLite in-memory database (configured in `phpunit.xml`). No external database is required.

```bash
# Run all tests
php artisan test

# Run with coverage (requires Xdebug or PCOV)
php artisan test --coverage

# Run a specific test file
php artisan test tests/Feature/TicketTierPublishTest.php

# Run a specific test by description
php artisan test --filter "admin can publish a draft ticket tier"

# Run in parallel (requires pestphp/pest-plugin-parallel)
php artisan test --parallel
```

### Test Coverage

| Test File | Scenarios |
|-----------|-----------|
| `TicketTierStoreTest` | Create success, draft default, auth (admin/viewer/unauth), validation, invalid channel, bad event_id |
| `TicketTierUniquenessTest` | Duplicate in same event (422), same name different events (201), recycled after soft-delete, self-update, cross-tier conflict |
| `TicketTierFilterTest` | Channel filter (all 3 values), event_id filter, pagination, `include=event` |
| `TicketTierPublishTest` | Publish draft, published_at timestamp, double-publish (422), viewer blocked, unauth blocked |
| `TicketTierSoftDeleteTest` | Soft-delete success, excluded from index, 404 on show, viewer blocked, unauth blocked, deleted_at timestamp |
| `TicketTierUpdateTest` | Partial update, omitted fields unchanged, channel change, invalid channel, viewer blocked, 404 |

---

## API Endpoints

Base URL: `http://localhost:8000/api`

All endpoints require `Authorization: Bearer {token}` header.

### GET /ticket-tiers

List all ticket tiers (paginated).

**Query Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `filter[channel]` | string | Filter by channel: `online`, `offline`, `partner` |
| `filter[event_id]` | integer | Filter by event |
| `filter[status]` | string | Filter by status: `draft`, `published` |
| `sort` | string | Sort field: `name`, `price_cents`, `quantity`, `created_at`. Prefix `-` for DESC |
| `include` | string | Eager-load relationships: `event` |
| `per_page` | integer | Results per page (default: 15) |

**Example Request:**
```
GET /api/ticket-tiers?filter[channel]=online&filter[event_id]=1&sort=-created_at&include=event&per_page=10
```

**Example Response (200):**
```json
{
  "data": [
    {
      "id": 1,
      "event_id": 1,
      "name": "General Admission",
      "description": "Standard entry.",
      "price_cents": 5000,
      "quantity": 200,
      "channel": "online",
      "status": "draft",
      "published_at": null,
      "created_at": "2024-01-01T00:00:00+00:00",
      "updated_at": "2024-01-01T00:00:00+00:00",
      "event": {
        "id": 1,
        "name": "Acme Conference",
        "slug": "acme-conference"
      }
    }
  ],
  "links": { "first": "...", "last": "...", "prev": null, "next": null },
  "meta": { "current_page": 1, "last_page": 1, "per_page": 10, "total": 1 }
}
```

---

### POST /ticket-tiers

Create a new ticket tier. Always created in `draft` status.

**Request Body:**
```json
{
  "event_id": 1,
  "name": "General Admission",
  "description": "Standard entry tier.",
  "price_cents": 5000,
  "quantity": 200,
  "channel": "online"
}
```

**Response (201):**
```json
{
  "success": true,
  "message": "Ticket tier created successfully.",
  "data": {
    "id": 1,
    "event_id": 1,
    "name": "General Admission",
    "price_cents": 5000,
    "quantity": 200,
    "channel": "online",
    "status": "draft",
    "published_at": null,
    "created_at": "2024-01-01T00:00:00+00:00",
    "updated_at": "2024-01-01T00:00:00+00:00"
  }
}
```

**Validation Errors (422):**
```json
{
  "success": false,
  "message": "The name has already been taken.",
  "errors": {
    "name": ["A ticket tier with this name already exists for the selected event."]
  }
}
```

---

### GET /ticket-tiers/{id}

Retrieve a single ticket tier. The `event` relationship is always eager-loaded.

**Response (200):**
```json
{
  "data": {
    "id": 1,
    "event_id": 1,
    "name": "General Admission",
    "status": "draft",
    "event": {
      "id": 1,
      "name": "Acme Conference",
      "slug": "acme-conference"
    }
  }
}
```

---

### PATCH /ticket-tiers/{id}

Partially update a ticket tier. All fields are optional.

**Request Body (any subset):**
```json
{
  "price_cents": 7500,
  "quantity": 150,
  "channel": "offline"
}
```

**Response (200):**
```json
{
  "success": true,
  "message": "Ticket tier updated successfully.",
  "data": { ... }
}
```

---

### DELETE /ticket-tiers/{id}

Soft-delete a ticket tier.

**Response (200):**
```json
{
  "success": true,
  "message": "Ticket tier deleted successfully.",
  "data": null
}
```

---

### POST /ticket-tiers/{id}/publish

Transition a tier from `draft` → `published`. Sets `published_at`.

**Response (200):**
```json
{
  "success": true,
  "message": "Ticket tier published successfully.",
  "data": {
    "id": 1,
    "status": "published",
    "published_at": "2024-01-15T12:00:00+00:00"
  }
}
```

**Already Published (422):**
```json
{
  "success": false,
  "message": "The status field is invalid.",
  "errors": {
    "status": ["This ticket tier has already been published."]
  }
}
```

---

## Postman Collection

A full Postman collection is included at `postman_collection.json`.

### Import

1. Open Postman → **Import** → select `postman_collection.json`
2. Go to the **Ticket Tier API** collection → **Variables** tab
3. Set the following variables:

| Variable | Value |
|----------|-------|
| `base_url` | `http://localhost:8000/api` |
| `token` | Your Sanctum token (from `php artisan tinker`) |
| `event_id` | ID of a seeded event (e.g., `1`) |
| `ticket_tier_id` | ID of a ticket tier you've created |

4. All requests inherit Bearer auth from the collection level.

---

## Design Decisions

### 1. Spatie Data v4 for Input Validation

`spatie/laravel-data` was chosen over standalone `FormRequest` classes because it collocates the input shape (typed properties) with its validation rules in a single class. `ValidationContext` enables dynamic rules (e.g., per-event uniqueness) without reaching into the request from outside the Data class.

`Optional` fields on `UpdateTicketTierData` allow true partial updates: unsubmitted fields are `Optional` instances rather than `null`, so `UpdateTicketTierAction` can distinguish "client sent null" from "client omitted the field."

### 2. Action Classes (Single Responsibility)

Each mutating operation has exactly one Action class with one `public execute()` method. This:
- Makes business logic independently testable
- Prevents controllers from accumulating logic over time
- Makes the call graph explicit and easy to trace in code review

### 3. `AllowedFilter::callback` for Channel

Channel filtering uses `AllowedFilter::callback()` to call the `forChannel` model scope. This keeps the filtering logic inside the model (where it belongs) while exposing it cleanly through the query builder.

### 4. Composite Unique Index vs. Application-Level Validation

The per-event uniqueness is enforced at **both** the database (composite unique index on `[event_id, name]`) and application (validation rule) layers. The DB constraint is the authoritative guard against race conditions; the application rule provides a human-friendly error message before the query is attempted.

### 5. ResponseEnvelope Resource

All mutating endpoints return `{ success, message, data }` through a single reusable `ResponseEnvelope` JsonResource. Read endpoints (`index`, `show`) use standard Laravel Resource/Collection format so consumers can use `data` and pagination `meta` directly.

### 6. Soft Deletes

`SoftDeletes` preserves audit history and allows name recycling logic to be driven by `whereNull('deleted_at')`. A permanently deleted tier with the same name within an event would violate the unique index; soft deletes avoid this issue.

### 7. Localization (`__()`) for All Messages

Every user-facing string passes through `__()`. This enables straightforward internationalisation later without touching PHP files. Validation messages, success messages, and error messages all live in `lang/en/*.php`.

---

## Tradeoffs

| Decision | Tradeoff |
|----------|----------|
| **SQLite for tests** | Fast, zero-config, but SQLite has subtle differences from MySQL (e.g., no strict mode). Production MySQL issues (collation, strict mode) won't surface in CI unless you add a MySQL container. |
| **`_ticket_tier_id` / `_event_id` in payload for update** | Passing internal IDs through the payload to `ValidationContext` is slightly unusual. The alternative is to inject the model into the Data class constructor, which isn't idiomatic for Spatie Data v4. This approach is well-documented in assumptions. |
| **No `PUT` endpoint** | Only `PATCH` (partial update) is implemented. `PUT` (full replacement) was not specified and would require all fields to be re-validated as required, conflicting with the `Optional` pattern. |
| **Sanctum token auth only** | No login/register endpoints are provided. Token issuance is out of scope for a Ticket Tier API. A companion Auth API would issue tokens. |
| **`per_page` not capped** | A malicious client could request `per_page=999999`. Capping is trivial (`min(abs($request->integer('per_page', 15)), 100)`) and would be added pre-production. |
| **No `PUT /restore` endpoint** | Soft-delete recovery was not specified. Adding it would follow the same Action pattern: `RestoreTicketTierAction::execute()` calling `$tier->restore()`. |
