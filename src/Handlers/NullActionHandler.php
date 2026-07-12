<?php

namespace Whilesmart\AgentActions\Handlers;

use Whilesmart\AgentActions\Contracts\ActionHandler;
use Whilesmart\AgentActions\Models\AgentAction;

/**
 * Built-in no-op handler. Marks an action executed without side effects; useful
 * for tests, demos, and dry-run action types.
 */
class NullActionHandler implements ActionHandler
{
    public function type(): string
    {
        return 'noop';
    }

    public function execute(AgentAction $action): mixed
    {
        return ['ok' => true];
    }
}
