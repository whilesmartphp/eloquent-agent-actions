<?php

namespace Whilesmart\AgentActions\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Throwable;
use Whilesmart\AgentActions\Models\AgentAction;

class AgentActionFailed
{
    use Dispatchable;

    public function __construct(
        public AgentAction $action,
        public ?Throwable $exception = null,
    ) {}
}
