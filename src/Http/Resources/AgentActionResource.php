<?php

namespace Whilesmart\AgentActions\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class AgentActionResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'owner_type' => $this->owner_type,
            'owner_id' => $this->owner_id,
            'action_type' => $this->action_type,
            'payload' => $this->payload ?? [],
            'metadata' => $this->metadata,
            'summary' => $this->summary,
            'risk' => $this->risk?->value,
            'auto_confirm' => (bool) $this->auto_confirm,
            'status' => $this->status?->value,
            'idempotency_key' => $this->idempotency_key,
            'batch' => $this->batch,
            'source_type' => $this->source_type,
            'source_id' => $this->source_id,
            'executed_resource_type' => $this->executed_resource_type,
            'executed_resource_id' => $this->executed_resource_id,
            'error' => $this->error,
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'next_trigger_at' => $this->next_trigger_at?->toIso8601String(),
            'repeat_rule' => $this->repeat_rule,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'executed_at' => $this->executed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
