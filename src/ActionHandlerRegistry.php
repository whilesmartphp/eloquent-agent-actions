<?php

namespace Whilesmart\AgentActions;

use InvalidArgumentException;
use Whilesmart\AgentActions\Contracts\ActionHandler;

/**
 * Maps an action_type to the handler that executes it. Handlers are the
 * extensibility seam: the package ships only 'noop', the host registers the
 * rest through config('agent-actions.handlers') or register() at runtime.
 */
class ActionHandlerRegistry
{
    /**
     * @var array<string, ActionHandler>
     */
    private array $handlers = [];

    /**
     * @param  ActionHandler|class-string<ActionHandler>  $handler
     */
    public function register(ActionHandler|string $handler): void
    {
        $instance = is_string($handler) ? app($handler) : $handler;

        if (! $instance instanceof ActionHandler) {
            throw new InvalidArgumentException('Handler must implement '.ActionHandler::class);
        }

        $this->handlers[$instance->type()] = $instance;
    }

    public function resolve(string $type): ?ActionHandler
    {
        return $this->handlers[$type] ?? null;
    }

    public function has(string $type): bool
    {
        return isset($this->handlers[$type]);
    }
}
