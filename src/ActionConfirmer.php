<?php

namespace Whilesmart\AgentActions;

use Whilesmart\AgentActions\Enums\ActionStatus;
use Whilesmart\AgentActions\Models\AgentAction;

/**
 * Turns a confirmation into the right outcome for one action or a whole batch:
 * an action scheduled for the future is armed for the scheduler, an immediate
 * one runs now through its handler. Batch confirmation reuses the same rule per
 * member, so a batch behaves exactly like confirming each action on its own.
 */
class ActionConfirmer
{
    public function __construct(private ActionExecutor $executor) {}

    /**
     * Confirm one action: arm it when its trigger is in the future, otherwise
     * execute it immediately. Returns the action in its resulting state.
     */
    public function confirm(AgentAction $action): AgentAction
    {
        $action->forceFill([
            'status' => ActionStatus::Confirmed->value,
            'confirmed_at' => now(),
        ])->save();

        $scheduledFor = $action->next_trigger_at ?? $action->scheduled_at;

        if ($scheduledFor !== null && $scheduledFor->isFuture()) {
            $action->forceFill(['next_trigger_at' => $scheduledFor])->save();

            return $action;
        }

        return $this->executor->execute($action);
    }

    /**
     * Confirm every still-pending action, tallying the outcome. Members that are
     * already resolved (executed, rejected, ...) are left untouched, so a
     * retried batch confirm is idempotent and one failing member never blocks
     * the rest.
     *
     * @param  iterable<AgentAction>  $actions
     * @return array{executed: int, armed: int, failed: int, skipped: int}
     */
    public function confirmMany(iterable $actions): array
    {
        $tally = ['executed' => 0, 'armed' => 0, 'failed' => 0, 'skipped' => 0];

        foreach ($actions as $action) {
            if (! $action->isPending()) {
                $tally['skipped']++;

                continue;
            }

            $confirmed = $this->confirm($action);

            $tally[match ($confirmed->status) {
                ActionStatus::Executed => 'executed',
                ActionStatus::Failed => 'failed',
                default => 'armed',
            }]++;
        }

        return $tally;
    }

    /**
     * Reject every still-pending action. Returns how many were rejected.
     *
     * @param  iterable<AgentAction>  $actions
     */
    public function rejectMany(iterable $actions): int
    {
        $rejected = 0;

        foreach ($actions as $action) {
            if (! $action->isPending()) {
                continue;
            }

            $action->forceFill(['status' => ActionStatus::Rejected->value])->save();
            $rejected++;
        }

        return $rejected;
    }
}
