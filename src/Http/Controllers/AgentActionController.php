<?php

namespace Whilesmart\AgentActions\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Whilesmart\AgentActions\ActionExecutor;
use Whilesmart\AgentActions\Enums\ActionStatus;
use Whilesmart\AgentActions\Http\Requests\StoreAgentActionRequest;
use Whilesmart\AgentActions\Http\Resources\AgentActionResource;
use Whilesmart\AgentActions\Models\AgentAction;
use Whilesmart\OwnerAccess\Concerns\AuthorizesOwnerController;

class AgentActionController extends Controller
{
    use AuthorizesOwnerController;

    public function index(Request $request): JsonResponse
    {
        $query = $this->scopeAccessibleOwners(AgentAction::query(), $request->user());

        if ($request->filled('owner_type') && $request->filled('owner_id')) {
            $query->forOwnerKey($request->input('owner_type'), $request->input('owner_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('action_type')) {
            $query->where('action_type', $request->input('action_type'));
        }

        $actions = $query->orderByDesc('created_at')
            ->paginate((int) $request->input('per_page', 25));

        return response()->json([
            'success' => true,
            'data' => AgentActionResource::collection($actions)->response()->getData(true),
        ]);
    }

    public function store(StoreAgentActionRequest $request): JsonResponse
    {
        $action = AgentAction::create($request->validated());

        return response()->json([
            'success' => true,
            'data' => new AgentActionResource($action),
        ], 201);
    }

    public function show(AgentAction $action, Request $request): JsonResponse
    {
        $this->authorizeAccessTo($action, $request->user());

        return response()->json([
            'success' => true,
            'data' => new AgentActionResource($action),
        ]);
    }

    /**
     * Confirm an action. A future-scheduled action is armed for the scheduler;
     * an immediate one runs now through its handler.
     */
    public function confirm(AgentAction $action, Request $request): JsonResponse
    {
        $this->authorizeAccessTo($action, $request->user());

        $action->forceFill([
            'status' => ActionStatus::Confirmed->value,
            'confirmed_at' => now(),
        ])->save();

        $scheduledFor = $action->next_trigger_at ?? $action->scheduled_at;

        if ($scheduledFor !== null && $scheduledFor->isFuture()) {
            $action->forceFill(['next_trigger_at' => $scheduledFor])->save();
        } else {
            app(ActionExecutor::class)->execute($action);
        }

        return response()->json([
            'success' => true,
            'data' => new AgentActionResource($action->fresh()),
        ]);
    }

    public function reject(AgentAction $action, Request $request): JsonResponse
    {
        $this->authorizeAccessTo($action, $request->user());

        $action->forceFill(['status' => ActionStatus::Rejected->value])->save();

        return response()->json([
            'success' => true,
            'data' => new AgentActionResource($action->fresh()),
        ]);
    }
}
