<?php

namespace Whilesmart\AgentActions;

use Illuminate\Database\Eloquent\Model;
use Throwable;
use Whilesmart\AgentActions\Enums\ActionStatus;
use Whilesmart\AgentActions\Events\AgentActionExecuted;
use Whilesmart\AgentActions\Events\AgentActionFailed;
use Whilesmart\AgentActions\Models\AgentAction;

/**
 * Runs an action through its registered handler. Idempotent: an already
 * executed action is returned untouched. Success records the executed resource
 * and stamps executed_at; any throw is caught and recorded as a failure.
 */
class ActionExecutor
{
    public function __construct(private ActionHandlerRegistry $registry) {}

    public function execute(AgentAction $action): AgentAction
    {
        if ($action->isExecuted()) {
            return $action;
        }

        $handler = $this->registry->resolve($action->action_type);

        if ($handler === null) {
            return $this->fail($action, "No handler registered for action type: {$action->action_type}");
        }

        try {
            $result = $handler->execute($action);
        } catch (Throwable $e) {
            return $this->fail($action, $e->getMessage(), $e);
        }

        $attributes = [
            'status' => ActionStatus::Executed->value,
            'executed_at' => now(),
            'error' => null,
        ];

        if ($result instanceof Model) {
            $attributes['executed_resource_type'] = $result->getMorphClass();
            $attributes['executed_resource_id'] = $result->getKey();
        }

        $action->forceFill($attributes)->save();

        event(new AgentActionExecuted($action, $result));

        return $action;
    }

    private function fail(AgentAction $action, string $error, ?Throwable $exception = null): AgentAction
    {
        $action->forceFill([
            'status' => ActionStatus::Failed->value,
            'error' => $error,
        ])->save();

        event(new AgentActionFailed($action, $exception));

        return $action;
    }
}
