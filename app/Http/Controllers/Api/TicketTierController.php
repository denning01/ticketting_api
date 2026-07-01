<?php

namespace App\Http\Controllers\Api;

use App\Actions\TicketTier\CreateTicketTierAction;
use App\Actions\TicketTier\DeleteTicketTierAction;
use App\Actions\TicketTier\PublishTicketTierAction;
use App\Actions\TicketTier\UpdateTicketTierAction;
use App\Data\CreateTicketTierData;
use App\Data\UpdateTicketTierData;
use App\Http\Controllers\Controller;
use App\Http\Resources\ResponseEnvelope;
use App\Http\Resources\TicketTierResource;
use App\Models\TicketTier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;
use Throwable;

/**
 * Controllers contain NO business logic. They:
 *   1. authorize the request
 *   2. validate input via a Spatie Data class
 *   3. delegate the write to an Action
 *   4. shape the response via a Resource / ResponseEnvelope
 */
class TicketTierController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', TicketTier::class);

        $ticketTiers = QueryBuilder::for(TicketTier::class)
            ->allowedFilters([
                AllowedFilter::exact('event_id'),
                AllowedFilter::exact('status'),
                AllowedFilter::callback('channel', function ($query, $value) {
                    $query->forChannel($value);
                }),
            ])
            ->allowedSorts(['name', 'price_cents', 'quantity', 'created_at'])
            ->allowedIncludes(['event'])
            ->latest()
            ->paginate($request->integer('per_page', 15))
            ->appends($request->query());

        return TicketTierResource::collection($ticketTiers);
    }

    public function store(Request $request)
    {
        $this->authorize('create', TicketTier::class);

        try {
            $data = CreateTicketTierData::from($request);

            $ticketTier = DB::transaction(
                fn () => app(CreateTicketTierAction::class)->execute($data)
            );

            return ResponseEnvelope::envelope(
                new TicketTierResource($ticketTier),
                __('ticket-tiers.created'),
            )->response()->setStatusCode(201);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error('Failed to create ticket tier', [
                'message' => $e->getMessage(),
                'event_id' => $request->input('event_id'),
            ]);

            return ResponseEnvelope::envelope(null, __('ticket-tiers.create_failed'), false)
                ->response()->setStatusCode(500);
        }
    }

    public function show(TicketTier $ticketTier)
    {
        $this->authorize('view', $ticketTier);

        return new TicketTierResource($ticketTier->load('event'));
    }

    public function update(Request $request, TicketTier $ticketTier)
    {
        $this->authorize('update', $ticketTier);

        try {
            $payload = array_merge($request->all(), [
                '_ticket_tier_id' => $ticketTier->id,
                '_event_id' => $ticketTier->event_id,
            ]);

            $data = UpdateTicketTierData::from($payload);

            $ticketTier = DB::transaction(
                fn () => app(UpdateTicketTierAction::class)->execute($ticketTier, $data)
            );

            return ResponseEnvelope::envelope(
                new TicketTierResource($ticketTier),
                __('ticket-tiers.updated'),
            )->response()->setStatusCode(200);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error('Failed to update ticket tier', [
                'message' => $e->getMessage(),
                'ticket_tier_id' => $ticketTier->id,
            ]);

            return ResponseEnvelope::envelope(null, __('ticket-tiers.update_failed'), false)
                ->response()->setStatusCode(500);
        }
    }

    public function destroy(TicketTier $ticketTier)
    {
        $this->authorize('delete', $ticketTier);

        try {
            DB::transaction(
                fn () => app(DeleteTicketTierAction::class)->execute($ticketTier)
            );

            return ResponseEnvelope::envelope(null, __('ticket-tiers.deleted'))
                ->response()->setStatusCode(200);
        } catch (Throwable $e) {
            Log::error('Failed to delete ticket tier', [
                'message' => $e->getMessage(),
                'ticket_tier_id' => $ticketTier->id,
            ]);

            return ResponseEnvelope::envelope(null, __('ticket-tiers.delete_failed'), false)
                ->response()->setStatusCode(500);
        }
    }

    public function publish(TicketTier $ticketTier)
    {
        $this->authorize('publish', $ticketTier);

        try {
            $ticketTier = DB::transaction(
                fn () => app(PublishTicketTierAction::class)->execute($ticketTier)
            );

            return ResponseEnvelope::envelope(
                new TicketTierResource($ticketTier),
                __('ticket-tiers.published'),
            )->response()->setStatusCode(200);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error('Failed to publish ticket tier', [
                'message' => $e->getMessage(),
                'ticket_tier_id' => $ticketTier->id,
            ]);

            return ResponseEnvelope::envelope(null, __('ticket-tiers.publish_failed'), false)
                ->response()->setStatusCode(500);
        }
    }
}
