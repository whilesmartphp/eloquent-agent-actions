<?php

use Whilesmart\AgentActions\Models\AgentAction;

return [
    'register_routes' => env('AGENT_ACTIONS_REGISTER_ROUTES', true),
    'route_prefix' => env('AGENT_ACTIONS_ROUTE_PREFIX', 'api'),
    'route_middleware' => ['api', 'auth:sanctum'],
    'agent_actions_table' => env('AGENT_ACTIONS_TABLE', 'agent_actions'),

    'models' => [
        'action' => AgentAction::class,
    ],

    // Action handlers the host registers, keyed by the action_type they answer
    // to. Each entry is an ActionHandler instance or class-string. The package
    // ships only the built-in 'noop' handler; mail/webhook/etc. belong here.
    'handlers' => [
        // \App\AgentActions\SendMailHandler::class,
    ],
];
