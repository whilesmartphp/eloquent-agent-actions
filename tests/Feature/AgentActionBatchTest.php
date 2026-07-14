<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CustomAgentAction;
use Tests\Support\ExplodingActionHandler;
use Tests\Support\RecordingActionHandler;
use Tests\Support\TestOwner;
use Tests\TestCase;
use Whilesmart\AgentActions\ActionHandlerRegistry;
use Whilesmart\AgentActions\Models\AgentAction;

class AgentActionBatchTest extends TestCase
{
    #[Test]
    public function proposing_a_batch_shares_one_id_across_all_actions(): void
    {
        $owner = TestOwner::create();

        $actions = $owner->proposeActionBatch([
            ['action_type' => 'test.echo', 'payload' => ['label' => 'a']],
            ['action_type' => 'test.echo', 'payload' => ['label' => 'b']],
            ['action_type' => 'test.echo', 'payload' => ['label' => 'c']],
        ], ['risk' => 'low']);

        $batch = $actions->first()->batch;

        $this->assertNotNull($batch);
        $this->assertCount(3, $actions);
        $this->assertCount(1, $actions->pluck('batch')->unique());
        $this->assertEquals(3, AgentAction::query()->forBatch($batch)->where('status', 'proposed')->count());
        $this->assertEquals('low', $actions->first()->risk->value);
    }

    #[Test]
    public function an_owners_actions_use_the_configured_action_model(): void
    {
        config()->set('agent-actions.models.action', CustomAgentAction::class);
        $owner = TestOwner::create();

        $actions = $owner->proposeActionBatch([
            ['action_type' => 'test.echo', 'payload' => ['label' => 'a']],
        ]);

        $this->assertInstanceOf(CustomAgentAction::class, $actions->first());
        $this->assertInstanceOf(CustomAgentAction::class, $owner->agentActions()->first());
    }

    #[Test]
    public function confirming_a_batch_executes_every_member_through_its_handler(): void
    {
        app(ActionHandlerRegistry::class)->register(new RecordingActionHandler);
        $owner = TestOwner::create();

        $batch = $owner->proposeActionBatch([
            ['action_type' => 'test.echo', 'payload' => ['label' => 'a']],
            ['action_type' => 'test.echo', 'payload' => ['label' => 'b']],
        ])->first()->batch;

        $this->postJson("/api/agent-actions/batches/{$batch}/confirm")
            ->assertOk()
            ->assertJsonPath('data.summary.executed', 2)
            ->assertJsonPath('data.summary.failed', 0);

        $this->assertCount(2, RecordingActionHandler::$handled);
        $this->assertEquals(2, AgentAction::query()->forBatch($batch)->where('status', 'executed')->count());
    }

    #[Test]
    public function confirming_a_batch_is_partial_safe_when_one_member_fails(): void
    {
        app(ActionHandlerRegistry::class)->register(new RecordingActionHandler);
        app(ActionHandlerRegistry::class)->register(new ExplodingActionHandler);
        $owner = TestOwner::create();

        $batch = $owner->proposeActionBatch([
            ['action_type' => 'test.echo', 'payload' => ['label' => 'ok']],
            ['action_type' => 'test.boom'],
            ['action_type' => 'test.echo', 'payload' => ['label' => 'also-ok']],
        ])->first()->batch;

        $this->postJson("/api/agent-actions/batches/{$batch}/confirm")
            ->assertOk()
            ->assertJsonPath('data.summary.executed', 2)
            ->assertJsonPath('data.summary.failed', 1);

        $this->assertEquals(1, AgentAction::query()->forBatch($batch)->where('status', 'failed')->count());
        $this->assertEquals(2, AgentAction::query()->forBatch($batch)->where('status', 'executed')->count());
    }

    #[Test]
    public function re_confirming_a_batch_skips_already_resolved_members(): void
    {
        app(ActionHandlerRegistry::class)->register(new RecordingActionHandler);
        $owner = TestOwner::create();

        $batch = $owner->proposeActionBatch([
            ['action_type' => 'test.echo', 'payload' => ['label' => 'a']],
            ['action_type' => 'test.echo', 'payload' => ['label' => 'b']],
        ])->first()->batch;

        $this->postJson("/api/agent-actions/batches/{$batch}/confirm")->assertOk();

        $this->postJson("/api/agent-actions/batches/{$batch}/confirm")
            ->assertOk()
            ->assertJsonPath('data.summary.executed', 0)
            ->assertJsonPath('data.summary.skipped', 2);
    }

    #[Test]
    public function rejecting_a_batch_rejects_all_pending_members(): void
    {
        $owner = TestOwner::create();

        $batch = $owner->proposeActionBatch([
            ['action_type' => 'noop'],
            ['action_type' => 'noop'],
        ])->first()->batch;

        $this->postJson("/api/agent-actions/batches/{$batch}/reject")
            ->assertOk()
            ->assertJsonPath('data.rejected', 2);

        $this->assertEquals(2, AgentAction::query()->forBatch($batch)->where('status', 'rejected')->count());
    }

    #[Test]
    public function a_future_scheduled_batch_is_armed_not_executed(): void
    {
        app(ActionHandlerRegistry::class)->register(new RecordingActionHandler);
        $owner = TestOwner::create();

        $batch = $owner->proposeActionBatch([
            ['action_type' => 'test.echo', 'payload' => ['label' => 'later']],
        ], [
            'scheduled_at' => now()->addDay(),
            'next_trigger_at' => now()->addDay(),
        ])->first()->batch;

        $this->postJson("/api/agent-actions/batches/{$batch}/confirm")
            ->assertOk()
            ->assertJsonPath('data.summary.armed', 1)
            ->assertJsonPath('data.summary.executed', 0);

        $this->assertEmpty(RecordingActionHandler::$handled);
        $this->assertEquals(1, AgentAction::query()->forBatch($batch)->where('status', 'confirmed')->count());
    }

    #[Test]
    public function confirming_an_unknown_batch_returns_not_found(): void
    {
        $this->postJson('/api/agent-actions/batches/11111111-1111-1111-1111-111111111111/confirm')
            ->assertNotFound();
    }

    #[Test]
    public function it_shows_a_batch_with_its_members(): void
    {
        $owner = TestOwner::create();

        $batch = $owner->proposeActionBatch([
            ['action_type' => 'noop'],
            ['action_type' => 'noop'],
        ])->first()->batch;

        $this->getJson("/api/agent-actions/batches/{$batch}")
            ->assertOk()
            ->assertJsonPath('data.batch', $batch)
            ->assertJsonCount(2, 'data.actions')
            ->assertJsonPath('data.actions.0.batch', $batch);
    }

    protected function setUp(): void
    {
        parent::setUp();
        RecordingActionHandler::$handled = [];
    }
}
