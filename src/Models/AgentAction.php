<?php

namespace Whilesmart\AgentActions\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Whilesmart\AgentActions\Database\Factories\AgentActionFactory;
use Whilesmart\AgentActions\Enums\ActionRisk;
use Whilesmart\AgentActions\Enums\ActionStatus;

class AgentAction extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    protected $attributes = [
        'status' => 'proposed',
        'risk' => 'medium',
        'auto_confirm' => false,
    ];

    protected $casts = [
        'payload' => 'array',
        'metadata' => 'array',
        'risk' => ActionRisk::class,
        'status' => ActionStatus::class,
        'auto_confirm' => 'boolean',
        'scheduled_at' => 'datetime',
        'next_trigger_at' => 'datetime',
        'expires_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'executed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $action) {
            if (empty($action->idempotency_key)) {
                $action->idempotency_key = (string) Str::uuid();
            }
        });
    }

    public function getTable(): string
    {
        return config('agent-actions.agent_actions_table', 'agent_actions');
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The host entity that triggered this action (a chat message, an email, a
     * webhook event). Null for an action raised without one.
     */
    public function source(): MorphTo
    {
        return $this->morphTo('source');
    }

    public function executedResource(): MorphTo
    {
        return $this->morphTo('executed_resource');
    }

    public function isPending(): bool
    {
        return $this->status === ActionStatus::Proposed;
    }

    public function isExecuted(): bool
    {
        return $this->status === ActionStatus::Executed;
    }

    /**
     * Actions whose trigger time has passed and that are cleared to run: either
     * explicitly confirmed, or proposed with auto_confirm set.
     */
    public function scopeDue(Builder $query): Builder
    {
        return $query->whereNotNull('next_trigger_at')
            ->where('next_trigger_at', '<=', now())
            ->where(function (Builder $q) {
                $q->where('status', ActionStatus::Confirmed->value)
                    ->orWhere(function (Builder $inner) {
                        $inner->where('status', ActionStatus::Proposed->value)
                            ->where('auto_confirm', true);
                    });
            });
    }

    public function scopeForOwnerKey(Builder $query, string $ownerType, mixed $ownerId): Builder
    {
        return $query->where('owner_type', $ownerType)
            ->where('owner_id', $ownerId);
    }

    public function scopeForBatch(Builder $query, string $batch): Builder
    {
        return $query->where('batch', $batch);
    }

    protected static function newFactory(): AgentActionFactory
    {
        return AgentActionFactory::new();
    }
}
