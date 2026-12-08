<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesActiveAiAgent;
use App\Models\AgentRun;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAgentRunRequest extends FormRequest
{
    use ValidatesActiveAiAgent;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ai_agent_id' => ['sometimes', 'required', 'integer', 'exists:ai_agents,id'],
            'prompt_input' => ['sometimes', 'required', 'string'],
            'response_output' => ['sometimes', 'nullable', 'string'],
            'input_tokens' => ['sometimes', 'integer', 'min:0'],
            'output_tokens' => ['sometimes', 'integer', 'min:0'],
            'status' => ['sometimes', 'required', Rule::in(AgentRun::STATUSES)],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        /** @var AgentRun|null $agentRun */
        $agentRun = $this->route('agent_run');

        return [
            fn (Validator $validator) => $this->validateAgentIsActive(
                $validator,
                $agentRun?->ai_agent_id
            ),
        ];
    }
}
