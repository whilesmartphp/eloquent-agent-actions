<?php

namespace Whilesmart\AgentActions\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Whilesmart\AgentActions\Models\AgentAction;

class AgentActionExecuted
{
    use Dispatchable;

    public function __construct(
        public AgentAction $action,
        public mixed $result = null,
    ) {}
}
