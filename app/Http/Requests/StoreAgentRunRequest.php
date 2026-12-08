<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesActiveAiAgent;
use App\Models\AgentRun;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAgentRunRequest extends FormRequest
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
            'ai_agent_id' => ['required', 'integer', 'exists:ai_agents,id'],
            'prompt_input' => ['required', 'string'],
            'response_output' => ['nullable', 'string'],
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
        return [
            fn (Validator $validator) => $this->validateAgentIsActive($validator),
        ];
    }
}
