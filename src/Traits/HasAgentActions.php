<?php

namespace Whilesmart\AgentActions\Traits;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Whilesmart\AgentActions\Models\AgentAction;

trait HasAgentActions
{
    public function agentActions(): MorphMany
    {
        return $this->morphMany(AgentAction::class, 'owner');
    }
}
