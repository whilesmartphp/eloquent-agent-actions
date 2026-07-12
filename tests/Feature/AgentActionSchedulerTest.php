<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\RecordingActionHandler;
use Tests\TestCase;
use Whilesmart\AgentActions\ActionHandlerRegistry;
use Whilesmart\AgentActions\Models\AgentAction;

class AgentActionSchedulerTest extends TestCase
{
    private const OWNER = 'App\\Models\\Workspace';

    protected function setUp(): void
    {
        parent::setUp();
        RecordingActionHandler::$handled = [];
        app(ActionHandlerRegistry::class)->register(new RecordingActionHandler);
    }

    #[Test]
    public function it_executes_a_due_scheduled_action(): void
    {
        $action = AgentAction::create([
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'action_type' => 'test.echo',
            'payload' => ['label' => 'scheduled'],
            'status' => 'confirmed',
            'next_trigger_at' => now()->subMinute(),
        ]);

        $this->artisan('agent-actions:process-due')->assertExitCode(0);

        $this->assertSame('executed', $action->fresh()->status->value);
        $this->assertContains($action->id, RecordingActionHandler::$handled);
    }

    #[Test]
    public function it_leaves_a_future_action_untouched(): void
    {
        $action = AgentAction::create([
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'action_type' => 'test.echo',
            'status' => 'confirmed',
            'next_trigger_at' => now()->addDay(),
        ]);

        $this->artisan('agent-actions:process-due')->assertExitCode(0);

        $this->assertSame('confirmed', $action->fresh()->status->value);
        $this->assertEmpty(RecordingActionHandler::$handled);
    }

    #[Test]
    public function it_reschedules_a_recurring_action_after_running(): void
    {
        $action = AgentAction::create([
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'action_type' => 'test.echo',
            'status' => 'confirmed',
            'scheduled_at' => now()->subDays(2),
            'next_trigger_at' => now()->subMinute(),
            'repeat_rule' => 'FREQ=DAILY',
        ]);

        $this->artisan('agent-actions:process-due')->assertExitCode(0);

        $fresh = $action->fresh();
        $this->assertSame('confirmed', $fresh->status->value);
        $this->assertTrue($fresh->next_trigger_at->isFuture());
        $this->assertContains($action->id, RecordingActionHandler::$handled);
    }
}
