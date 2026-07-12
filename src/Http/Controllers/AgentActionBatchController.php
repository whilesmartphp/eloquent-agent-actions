<?php

namespace Whilesmart\AgentActions\Http\Controllers;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Whilesmart\AgentActions\ActionConfirmer;
use Whilesmart\AgentActions\Http\Resources\AgentActionResource;
use Whilesmart\AgentActions\Models\AgentAction;
use Whilesmart\OwnerAccess\Concerns\AuthorizesOwnerController;

/**
 * Confirms or rejects a whole batch of actions proposed together (see
 * HasAgentActions::proposeActionBatch). Every member runs through the same
 * per-action rules, so a batch is just a labelled set of ordinary actions.
 */
class AgentActionBatchController extends Controller
{
    use AuthorizesOwnerController;

    public function show(string $batch, Request $request): JsonResponse
    {
        $actions = $this->accessibleBatch($batch, $request);

        return response()->json([
            'success' => true,
            'data' => [
                'batch' => $batch,
                'actions' => AgentActionResource::collection($actions),
            ],
        ]);
    }

    public function confirm(string $batch, Request $request): JsonResponse
    {
        $actions = $this->accessibleBatch($batch, $request);

        $summary = app(ActionConfirmer::class)->confirmMany($actions);

        return response()->json([
            'success' => true,
            'data' => [
                'batch' => $batch,
                'summary' => $summary,
                'actions' => AgentActionResource::collection($this->accessibleBatch($batch, $request)),
            ],
        ]);
    }

    public function reject(string $batch, Request $request): JsonResponse
    {
        $actions = $this->accessibleBatch($batch, $request);

        $rejected = app(ActionConfirmer::class)->rejectMany($actions);

        return response()->json([
            'success' => true,
            'data' => [
                'batch' => $batch,
                'rejected' => $rejected,
            ],
        ]);
    }

    /**
     * The batch's members the current user may access. A batch with no
     * accessible members is indistinguishable from a missing one: 404.
     *
     * @return Collection<int, AgentAction>
     */
    private function accessibleBatch(string $batch, Request $request): Collection
    {
        /** @var class-string<AgentAction> $model */
        $model = config('agent-actions.models.action', AgentAction::class);

        $actions = $this->scopeAccessibleOwners($model::query(), $request->user())
            ->forBatch($batch)
            ->get();

        if ($actions->isEmpty()) {
            throw new NotFoundHttpException('No accessible actions found for that batch.');
        }

        return $actions;
    }
}
