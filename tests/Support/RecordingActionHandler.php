<?php

namespace Tests\Support;

use Whilesmart\AgentActions\Contracts\ActionHandler;
use Whilesmart\AgentActions\Models\AgentAction;

/**
 * Test handler that persists a resource from the action payload and returns it,
 * so the executor records executed_resource. Records the actions it ran.
 */
class RecordingActionHandler implements ActionHandler
{
    /** @var array<int, int> */
    public static array $handled = [];

    public function type(): string
    {
        return 'test.echo';
    }

    public function execute(AgentAction $action): mixed
    {
        self::$handled[] = $action->id;

        return TestResource::create([
            'label' => $action->payload['label'] ?? null,
        ]);
    }
}
