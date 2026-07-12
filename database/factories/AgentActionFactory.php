<?php

namespace Whilesmart\AgentActions\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Whilesmart\AgentActions\Enums\ActionRisk;
use Whilesmart\AgentActions\Enums\ActionStatus;
use Whilesmart\AgentActions\Models\AgentAction;

class AgentActionFactory extends Factory
{
    protected $model = AgentAction::class;

    public function definition(): array
    {
        return [
            'action_type' => 'noop',
            'payload' => [],
            'metadata' => [],
            'summary' => $this->faker->sentence(),
            'risk' => ActionRisk::Medium->value,
            'auto_confirm' => false,
            'status' => ActionStatus::Proposed->value,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn () => [
            'status' => ActionStatus::Confirmed->value,
            'confirmed_at' => now(),
        ]);
    }

    public function dueNow(): static
    {
        return $this->state(fn () => [
            'status' => ActionStatus::Confirmed->value,
            'next_trigger_at' => now()->subMinute(),
        ]);
    }
}
