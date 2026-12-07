<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\HistoryEvent;
use App\Enums\Role;
use Database\Factories\HistoryEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One line of a request's history: its submission, an assignment change or a
 * state change. Only the three actions in app/Actions create entries, inside the
 * transaction of the change they record. Entries are never changed or deleted:
 * this model refuses, and on SQLite so do the database triggers.
 *
 * from_state and to_state hold state codes as plain strings, not enum casts, so
 * an entry with a retired code still loads.
 */
#[Fillable([
    'service_request_id', 'event', 'actor_id', 'actor_role', 'from_state', 'to_state',
    'from_agent_id', 'to_agent_id', 'note', 'created_at',
])]
class HistoryEntry extends Model
{
    /** @use HasFactory<HistoryEntryFactory> */
    use HasFactory;

    /** Entries have a created_at only. */
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'service_request_id' => 'integer',
            'event' => HistoryEvent::class,
            'actor_id' => 'integer',
            'actor_role' => Role::class,
            'from_agent_id' => 'integer',
            'to_agent_id' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn (): never => throw new LogicException('History entries are append-only.'));
        static::deleting(fn (): never => throw new LogicException('History entries are append-only.'));
    }

    /**
     * @return BelongsTo<ServiceRequest, $this>
     */
    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function fromAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_agent_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function toAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_agent_id');
    }
}
