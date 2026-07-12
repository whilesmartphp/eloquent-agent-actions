<?php

namespace Whilesmart\AgentActions\Contracts;

use Whilesmart\AgentActions\Models\AgentAction;

interface ActionHandler
{
    /**
     * The action_type this handler answers to (e.g. 'send_mail').
     */
    public function type(): string;

    /**
     * Perform the action. Return an Eloquent model to record it as the action's
     * executed resource, an array result, or null. Throwing marks the action
     * failed with the exception message.
     */
    public function execute(AgentAction $action): mixed;
}
