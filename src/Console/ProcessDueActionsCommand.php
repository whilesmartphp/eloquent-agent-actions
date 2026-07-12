<?php

namespace Whilesmart\AgentActions\Console;

use DateTimeInterface;
use Illuminate\Console\Command;
use RRule\RRule;
use Throwable;
use Whilesmart\AgentActions\ActionExecutor;
use Whilesmart\AgentActions\Enums\ActionStatus;
use Whilesmart\AgentActions\Models\AgentAction;

class ProcessDueActionsCommand extends Command
{
    protected $signature = 'agent-actions:process-due';

    protected $description = 'Execute agent actions whose scheduled trigger time has passed.';

    public function handle(ActionExecutor $executor): int
    {
        /** @var class-string<AgentAction> $model */
        $model = config('agent-actions.models.action', AgentAction::class);

        $processed = 0;

        $model::query()->due()->get()->each(function (AgentAction $action) use ($executor, &$processed) {
            $executor->execute($action->refresh());
            $processed++;

            $this->reschedule($action->refresh());
        });

        $this->info("Processed {$processed} due action(s).");

        return self::SUCCESS;
    }

    /**
     * A recurring action returns to a confirmed, re-triggerable state with its
     * next occurrence computed from the RRULE. Without a valid next occurrence
     * it stays in its executed/failed terminal state.
     */
    private function reschedule(AgentAction $action): void
    {
        if (empty($action->repeat_rule) || $action->status !== ActionStatus::Executed) {
            return;
        }

        $next = $this->nextOccurrence($action);

        if ($next === null) {
            return;
        }

        $action->forceFill([
            'status' => ActionStatus::Confirmed->value,
            'next_trigger_at' => $next,
        ])->save();
    }

    private function nextOccurrence(AgentAction $action): ?DateTimeInterface
    {
        try {
            $start = $action->scheduled_at ?? $action->next_trigger_at ?? now();
            $rrule = new RRule($action->repeat_rule, $start);

            foreach ($rrule as $occurrence) {
                if ($occurrence > now()) {
                    return $occurrence;
                }
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }
}
