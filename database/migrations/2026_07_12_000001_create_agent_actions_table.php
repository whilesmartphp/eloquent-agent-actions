<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('agent-actions.agent_actions_table', 'agent_actions'), function (Blueprint $table) {
            $table->id();
            $table->morphs('owner');

            $table->string('action_type');
            $table->json('payload')->nullable();
            $table->json('metadata')->nullable();
            $table->text('summary')->nullable();
            $table->string('risk')->default('medium');
            $table->boolean('auto_confirm')->default(false);
            $table->string('status')->default('proposed');
            $table->string('idempotency_key')->unique();

            // Correlates actions proposed together so they can be confirmed or
            // rejected as one unit. Null for a standalone action.
            $table->uuid('batch')->nullable();

            // What triggered this action: the chat message, email, webhook event
            // or other host entity the agent was acting on when it proposed it.
            $table->nullableMorphs('source', 'agent_actions_source_index');

            $table->nullableMorphs('executed_resource', 'agent_actions_exec_resource_index');
            $table->text('error')->nullable();

            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('next_trigger_at')->nullable();
            $table->string('repeat_rule')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('executed_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['owner_type', 'owner_id', 'status']);
            $table->index(['next_trigger_at', 'status']);
            $table->index(['batch', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('agent-actions.agent_actions_table', 'agent_actions'));
    }
};
