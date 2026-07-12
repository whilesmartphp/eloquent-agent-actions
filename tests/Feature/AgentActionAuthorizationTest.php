<?php

namespace Tests\Feature;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Whilesmart\AgentActions\Models\AgentAction;
use Whilesmart\OwnerAccess\Contracts\OwnerAuthorizer;

class AgentActionAuthorizationTest extends TestCase
{
    private const OWNER = 'App\\Models\\Workspace';

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(OwnerAuthorizer::class, new class implements OwnerAuthorizer
        {
            public function authorize(?Authenticatable $user, string $ownerType, mixed $ownerId): bool
            {
                return false;
            }

            public function scope(Builder $query, ?Authenticatable $user, string $ownerTypeColumn = 'owner_type', string $ownerIdColumn = 'owner_id'): Builder
            {
                return $query->whereRaw('0 = 1');
            }
        });
    }

    #[Test]
    public function store_is_forbidden_when_authorizer_denies(): void
    {
        $this->postJson('/api/agent-actions', [
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'action_type' => 'noop',
        ])->assertForbidden();

        $this->assertDatabaseCount('agent_actions', 0);
    }

    #[Test]
    public function show_confirm_and_reject_are_forbidden_when_authorizer_denies(): void
    {
        $action = AgentAction::create([
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'action_type' => 'noop',
        ]);

        $this->getJson("/api/agent-actions/{$action->id}")->assertForbidden();
        $this->postJson("/api/agent-actions/{$action->id}/confirm")->assertForbidden();
        $this->postJson("/api/agent-actions/{$action->id}/reject")->assertForbidden();

        $this->assertSame('proposed', $action->fresh()->status->value);
    }

    #[Test]
    public function index_returns_nothing_when_scope_denies(): void
    {
        AgentAction::create([
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'action_type' => 'noop',
        ]);

        $this->getJson('/api/agent-actions')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 0);
    }
}
