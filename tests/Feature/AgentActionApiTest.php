<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\RecordingActionHandler;
use Tests\Support\TestResource;
use Tests\TestCase;
use Whilesmart\AgentActions\ActionHandlerRegistry;
use Whilesmart\AgentActions\Models\AgentAction;

class AgentActionApiTest extends TestCase
{
    private const OWNER = 'App\\Models\\Workspace';

    #[Test]
    public function it_creates_an_action_and_generates_an_idempotency_key(): void
    {
        $response = $this->postJson('/api/agent-actions', [
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'action_type' => 'test.echo',
            'payload' => ['label' => 'hello'],
            'metadata' => ['source' => 'agent-run-7'],
            'summary' => 'Echo hello',
            'risk' => 'low',
        ])->assertCreated()
            ->assertJsonPath('data.action_type', 'test.echo')
            ->assertJsonPath('data.status', 'proposed')
            ->assertJsonPath('data.metadata.source', 'agent-run-7');

        $this->assertNotEmpty($response->json('data.idempotency_key'));
        $this->assertDatabaseHas('agent_actions', [
            'owner_id' => 1,
            'action_type' => 'test.echo',
            'status' => 'proposed',
        ]);
    }

    #[Test]
    public function confirming_an_immediate_action_executes_it_through_the_handler(): void
    {
        app(ActionHandlerRegistry::class)->register(new RecordingActionHandler);

        $id = $this->postJson('/api/agent-actions', [
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'action_type' => 'test.echo',
            'payload' => ['label' => 'do-it'],
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/agent-actions/{$id}/confirm")
            ->assertOk()
            ->assertJsonPath('data.status', 'executed')
            ->assertJsonPath('data.executed_resource_type', TestResource::class);

        $action = AgentAction::find($id);
        $this->assertNotNull($action->executed_resource_id);
        $this->assertNotNull($action->executed_at);
        $this->assertContains($id, RecordingActionHandler::$handled);
    }

    #[Test]
    public function confirming_a_noop_action_marks_it_executed_via_the_builtin_handler(): void
    {
        $id = $this->postJson('/api/agent-actions', [
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'action_type' => 'noop',
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/agent-actions/{$id}/confirm")
            ->assertOk()
            ->assertJsonPath('data.status', 'executed');
    }

    #[Test]
    public function confirming_a_future_scheduled_action_arms_it_without_executing(): void
    {
        app(ActionHandlerRegistry::class)->register(new RecordingActionHandler);

        $id = $this->postJson('/api/agent-actions', [
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'action_type' => 'test.echo',
            'payload' => ['label' => 'later'],
            'scheduled_at' => now()->addDay()->toIso8601String(),
            'next_trigger_at' => now()->addDay()->toIso8601String(),
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/agent-actions/{$id}/confirm")
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertNull(AgentAction::find($id)->executed_at);
        $this->assertEmpty(RecordingActionHandler::$handled);
    }

    #[Test]
    public function it_rejects_an_action(): void
    {
        $action = AgentAction::create([
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'action_type' => 'test.echo',
        ]);

        $this->postJson("/api/agent-actions/{$action->id}/reject")
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');
    }

    #[Test]
    public function it_filters_actions_by_owner_and_status(): void
    {
        AgentAction::create(['owner_type' => self::OWNER, 'owner_id' => 1, 'action_type' => 'noop', 'status' => 'proposed']);
        AgentAction::create(['owner_type' => self::OWNER, 'owner_id' => 1, 'action_type' => 'noop', 'status' => 'executed']);

        $this->getJson('/api/agent-actions?owner_type='.urlencode(self::OWNER).'&owner_id=1&status=executed')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.status', 'executed');
    }

    #[Test]
    public function it_resolves_the_polymorphic_source_that_triggered_the_action(): void
    {
        $source = TestResource::create(['label' => 'chat-message']);

        $action = AgentAction::create([
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'action_type' => 'noop',
            'source_type' => $source->getMorphClass(),
            'source_id' => $source->getKey(),
        ]);

        $this->assertTrue($action->fresh()->source->is($source));
        $this->assertInstanceOf(TestResource::class, $action->fresh()->source);
    }

    protected function setUp(): void
    {
        parent::setUp();
        RecordingActionHandler::$handled = [];
    }
}
