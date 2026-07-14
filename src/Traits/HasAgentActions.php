<?php

namespace Whilesmart\AgentActions\Traits;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Whilesmart\AgentActions\Models\AgentAction;

trait HasAgentActions
{
    public function agentActions(): MorphMany
    {
        return $this->morphMany(config('agent-actions.models.action', AgentAction::class), 'owner');
    }

    /**
     * Propose several actions as one batch, sharing a generated batch id so they
     * can be confirmed or rejected together. Per-action attributes win over the
     * shared ones; the batch id is always stamped last.
     *
     * @param  array<int, array<string, mixed>>  $actions  Per-action attribute sets.
     * @param  array<string, mixed>  $shared  Attributes applied to every action.
     * @return Collection<int, AgentAction>
     */
    public function proposeActionBatch(array $actions, array $shared = []): Collection
    {
        $batch = (string) Str::uuid();

        return collect($actions)->map(fn (array $attributes): AgentAction => $this->agentActions()->create(
            array_merge($shared, $attributes, ['batch' => $batch])
        ));
    }
}
