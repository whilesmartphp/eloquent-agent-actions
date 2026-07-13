<?php

namespace Whilesmart\AgentActions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Whilesmart\OwnerAccess\Concerns\AuthorizesOwnerRequest;

class StoreAgentActionRequest extends FormRequest
{
    use AuthorizesOwnerRequest;

    public function authorize(): bool
    {
        return $this->authorizeOwnerInRequest();
    }

    public function rules(): array
    {
        return [
            'owner_type' => ['required', 'string'],
            'owner_id' => ['required'],
            'action_type' => ['required', 'string', 'max:120'],
            'payload' => ['nullable', 'array'],
            'metadata' => ['nullable', 'array'],
            'summary' => ['nullable', 'string'],
            'risk' => ['nullable', 'string', 'max:20'],
            'auto_confirm' => ['nullable', 'boolean'],
            'status' => ['nullable', 'string', 'max:40'],
            'idempotency_key' => ['nullable', 'string', 'max:191'],
            'batch' => ['nullable', 'uuid'],
            'source_type' => ['nullable', 'string', 'max:255'],
            'source_id' => ['nullable'],
            'scheduled_at' => ['nullable', 'date'],
            'next_trigger_at' => ['nullable', 'date'],
            'repeat_rule' => ['nullable', 'string', 'max:255'],
            'expires_at' => ['nullable', 'date'],
        ];
    }
}
