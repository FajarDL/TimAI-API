<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AiAgentResource extends JsonResource
{
    /**
     * Transform the AI agent resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'workspace_id' => $this->workspace_id,
            'name' => $this->name,
            'role' => $this->role,
            'model_name' => $this->model_name,
            'system_prompt' => $this->system_prompt,
            'is_active' => $this->is_active,
            'agent_runs_count' => $this->whenCounted('agentRuns'),
            'workspace' => new WorkspaceResource($this->whenLoaded('workspace')),
            'agent_runs' => AgentRunResource::collection($this->whenLoaded('agentRuns')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
