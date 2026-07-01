<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $event_id
 * @property string $name
 * @property string|null $description
 * @property int $price_cents
 * @property int $quantity
 * @property string $channel
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $published_at
 */
class TicketTier extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const CHANNEL_ONLINE = 'online';
    public const CHANNEL_OFFLINE = 'offline';
    public const CHANNEL_PARTNER = 'partner';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'event_id',
        'name',
        'description',
        'price_cents',
        'quantity',
        'channel',
        'status',
        'published_at',
    ];

    protected $casts = [
        'price_cents' => 'integer',
        'quantity' => 'integer',
        'published_at' => 'datetime',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    public function scopeForChannel(Builder $query, string $channel): Builder
    {
        return $query->where('channel', $channel);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }
}
