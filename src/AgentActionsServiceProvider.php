<?php

namespace Whilesmart\AgentActions;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Whilesmart\AgentActions\Console\ProcessDueActionsCommand;
use Whilesmart\AgentActions\Handlers\NullActionHandler;

class AgentActionsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/agent-actions.php', 'agent-actions');

        $this->app->singleton(ActionHandlerRegistry::class, function () {
            $registry = new ActionHandlerRegistry;

            $registry->register(new NullActionHandler);

            foreach ((array) config('agent-actions.handlers', []) as $handler) {
                $registry->register($handler);
            }

            return $registry;
        });

        $this->app->singleton(ActionExecutor::class, function ($app) {
            return new ActionExecutor($app->make(ActionHandlerRegistry::class));
        });

        $this->app->singleton(ActionConfirmer::class, function ($app) {
            return new ActionConfirmer($app->make(ActionExecutor::class));
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->publishes([
            __DIR__.'/../config/agent-actions.php' => config_path('agent-actions.php'),
        ], 'agent-actions-config');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'agent-actions-migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([
                ProcessDueActionsCommand::class,
            ]);
        }

        if (config('agent-actions.register_routes', true)) {
            Route::middleware(config('agent-actions.route_middleware', ['api', 'auth:sanctum']))
                ->prefix(config('agent-actions.route_prefix', 'api'))
                ->group(__DIR__.'/../routes/api.php');
        }
    }
}
