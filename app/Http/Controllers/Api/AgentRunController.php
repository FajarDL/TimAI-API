<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAgentRunRequest;
use App\Http\Requests\UpdateAgentRunRequest;
use App\Http\Resources\AgentRunResource;
use App\Models\AgentRun;
use App\Models\AiAgent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class AgentRunController extends Controller
{
    /**
     * Display a paginated list of AI agent execution runs with optional filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = $this->resolvePerPage($request);

        $request->validate([
            'ai_agent_id' => ['sometimes', 'integer', 'min:1'],
            'status' => ['sometimes', 'string', Rule::in(AgentRun::STATUSES)],
        ]);

        $runs = AgentRun::with('aiAgent.workspace')
            ->when($request->filled('ai_agent_id'), function ($query) use ($request): void {
                $query->where('ai_agent_id', $request->integer('ai_agent_id'));
            })
            ->when($request->filled('status'), function ($query) use ($request): void {
                $query->where('status', (string) $request->query('status'));
            })
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = (string) $request->query('search');
                $query->where('prompt_input', 'like', "%{$search}%");
            })
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return AgentRunResource::collection($runs);
    }

    /**
     * Store a new agent execution run and compute token & cost metrics on the server.
     */
    public function store(StoreAgentRunRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $agent = AiAgent::findOrFail($validated['ai_agent_id']);

        $inputTokens = (int) ($validated['input_tokens'] ?? 0);
        $outputTokens = (int) ($validated['output_tokens'] ?? 0);
        $metrics = $agent->calculateRunMetrics($inputTokens, $outputTokens);

        $agentRun = AgentRun::create([
            'ai_agent_id' => $agent->id,
            'prompt_input' => $validated['prompt_input'],
            'response_output' => $validated['response_output'] ?? null,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'total_tokens' => $metrics['total_tokens'],
            'estimated_cost_usd' => $metrics['estimated_cost_usd'],
            'status' => $validated['status'] ?? AgentRun::STATUS_PENDING,
        ]);

        $agentRun->load('aiAgent.workspace');

        return (new AgentRunResource($agentRun))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified agent execution run.
     */
    public function show(AgentRun $agentRun): AgentRunResource
    {
        $agentRun->load('aiAgent.workspace');

        return new AgentRunResource($agentRun);
    }

    /**
     * Update the specified agent execution run and recalculate token & cost metrics.
     */
    public function update(UpdateAgentRunRequest $request, AgentRun $agentRun): AgentRunResource
    {
        $validated = $request->validated();

        $targetAgentId = (int) ($validated['ai_agent_id'] ?? $agentRun->ai_agent_id);
        $agent = AiAgent::findOrFail($targetAgentId);

        $inputTokens = (int) ($validated['input_tokens'] ?? $agentRun->input_tokens);
        $outputTokens = (int) ($validated['output_tokens'] ?? $agentRun->output_tokens);
        $metrics = $agent->calculateRunMetrics($inputTokens, $outputTokens);

        $agentRun->update(array_merge($validated, $metrics));
        $agentRun->load('aiAgent.workspace');

        return new AgentRunResource($agentRun);
    }

    /**
     * Remove the specified agent execution run.
     */
    public function destroy(AgentRun $agentRun): Response
    {
        $agentRun->delete();

        return response()->noContent();
    }
}
