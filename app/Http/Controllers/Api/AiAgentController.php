<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAiAgentRequest;
use App\Http\Requests\UpdateAiAgentRequest;
use App\Http\Resources\AiAgentResource;
use App\Models\AiAgent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class AiAgentController extends Controller
{
    /**
     * Display a paginated list of AI agents with optional filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = $this->resolvePerPage($request);

        $request->validate([
            'workspace_id' => ['sometimes', 'integer', 'min:1'],
        ]);

        $isActiveFilter = null;
        if ($request->filled('is_active')) {
            $isActiveFilter = filter_var(
                $request->query('is_active'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );

            if ($isActiveFilter === null) {
                throw ValidationException::withMessages([
                    'is_active' => ['The is_active filter must be true or false (or 1/0).'],
                ]);
            }
        }

        $agents = AiAgent::with('workspace')
            ->withCount('agentRuns')
            ->when($request->filled('workspace_id'), function ($query) use ($request): void {
                $query->where('workspace_id', $request->integer('workspace_id'));
            })
            ->when($request->filled('role'), function ($query) use ($request): void {
                $query->where('role', (string) $request->query('role'));
            })
            ->when($request->filled('model_name'), function ($query) use ($request): void {
                $query->where('model_name', (string) $request->query('model_name'));
            })
            ->when($isActiveFilter !== null, function ($query) use ($isActiveFilter): void {
                $query->where('is_active', $isActiveFilter);
            })
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = (string) $request->query('search');
                $query->where('name', 'like', "%{$search}%");
            })
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return AiAgentResource::collection($agents);
    }

    /**
     * Store a newly created AI agent in a workspace.
     */
    public function store(StoreAiAgentRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = $validated['is_active'] ?? true;

        $aiAgent = AiAgent::create($validated);
        $aiAgent->load('workspace');

        return (new AiAgentResource($aiAgent))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified AI agent with its workspace and execution runs.
     */
    public function show(AiAgent $aiAgent): AiAgentResource
    {
        $aiAgent->load(['workspace', 'agentRuns'])->loadCount('agentRuns');

        return new AiAgentResource($aiAgent);
    }

    /**
     * Update the specified AI agent.
     */
    public function update(UpdateAiAgentRequest $request, AiAgent $aiAgent): AiAgentResource
    {
        $aiAgent->update($request->validated());
        $aiAgent->load('workspace')->loadCount('agentRuns');

        return new AiAgentResource($aiAgent);
    }

    /**
     * Remove the specified AI agent.
     */
    public function destroy(AiAgent $aiAgent): Response
    {
        $aiAgent->delete();

        return response()->noContent();
    }
}
