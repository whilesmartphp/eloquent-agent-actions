<?php

namespace Tests\Support;

use RuntimeException;
use Whilesmart\AgentActions\Contracts\ActionHandler;
use Whilesmart\AgentActions\Models\AgentAction;

/**
 * Test handler that always throws, so the executor records the action as failed.
 * Used to prove batch confirmation is partial-safe.
 */
class ExplodingActionHandler implements ActionHandler
{
    public function type(): string
    {
        return 'test.boom';
    }

    public function execute(AgentAction $action): mixed
    {
        throw new RuntimeException('boom');
    }
}
