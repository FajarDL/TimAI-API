<?php

namespace App\Http\Requests\Concerns;

use App\Models\AiAgent;
use Illuminate\Validation\Validator;

trait ValidatesActiveAiAgent
{
    /**
     * Validate that the referenced AI agent is active before attaching a run.
     */
    protected function validateAgentIsActive(Validator $validator, ?int $ignoreAgentId = null): void
    {
        if ($validator->errors()->has('ai_agent_id') || ! $this->filled('ai_agent_id')) {
            return;
        }

        $agentId = (int) $this->input('ai_agent_id');
        if ($ignoreAgentId !== null && $agentId === $ignoreAgentId) {
            return;
        }

        $agent = AiAgent::find($agentId);
        if ($agent !== null && ! $agent->is_active) {
            $validator->errors()->add(
                'ai_agent_id',
                'The selected AI agent is inactive and cannot accept runs.'
            );
        }
    }
}
