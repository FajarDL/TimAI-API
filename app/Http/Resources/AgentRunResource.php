<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AgentRunResource extends JsonResource
{
    /**
     * Transform the agent run resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ai_agent_id' => $this->ai_agent_id,
            'prompt_input' => $this->prompt_input,
            'response_output' => $this->response_output,
            'input_tokens' => $this->input_tokens,
            'output_tokens' => $this->output_tokens,
            'total_tokens' => $this->total_tokens,
            'estimated_cost_usd' => $this->estimated_cost_usd,
            'status' => $this->status,
            'ai_agent' => new AiAgentResource($this->whenLoaded('aiAgent')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
