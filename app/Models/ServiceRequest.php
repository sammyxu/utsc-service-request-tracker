<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Category;
use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\ServiceRequestState;
use Database\Factories\ServiceRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An IT service request. Only the three actions in app/Actions write it, so the
 * server-owned fields (requester, state, assigned agent, dates) never come from
 * input: only the four fields a requester types are fillable (SD-11).
 */
#[Fillable(['title', 'description', 'category', 'priority'])]
class ServiceRequest extends Model
{
    /** @use HasFactory<ServiceRequestFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requester_id' => 'integer',
            'assigned_agent_id' => 'integer',
            'category' => Category::class,
            'priority' => Priority::class,
            'state' => ServiceRequestState::class,
            'assigned_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * The display number, $serviceRequest->number: "SR-0042", or "SR-12345" past
     * 9,999. Derived from the id, never stored (D-12).
     */
    public function getNumberAttribute(): string
    {
        return sprintf('SR-%04d', $this->id);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_agent_id');
    }

    /**
     * Oldest first; entries with the same created_at keep the order they were written in.
     *
     * @return HasMany<HistoryEntry, $this>
     */
    public function history(): HasMany
    {
        return $this->hasMany(HistoryEntry::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * The requests this user may see: every request for an agent, only their own
     * for anyone else. Visibility comes before permission (SD-07, SD-08).
     *
     * @param  Builder<ServiceRequest>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->role !== Role::Agent) {
            $query->where('requester_id', $user->id);
        }
    }
}
