<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWorkspaceRequest;
use App\Http\Requests\UpdateWorkspaceRequest;
use App\Http\Resources\WorkspaceResource;
use App\Models\Workspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class WorkspaceController extends Controller
{
    /**
     * Display a paginated list of workspaces with optional name search.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = $this->resolvePerPage($request);

        $workspaces = Workspace::withCount('aiAgents')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = (string) $request->query('search');
                $query->where('name', 'like', "%{$search}%");
            })
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return WorkspaceResource::collection($workspaces);
    }

    /**
     * Store a newly created workspace.
     */
    public function store(StoreWorkspaceRequest $request): JsonResponse
    {
        $workspace = Workspace::create($request->validated());

        return (new WorkspaceResource($workspace))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified workspace along with its AI agents.
     */
    public function show(Workspace $workspace): WorkspaceResource
    {
        $workspace->load('aiAgents')->loadCount('aiAgents');

        return new WorkspaceResource($workspace);
    }

    /**
     * Update the specified workspace.
     */
    public function update(UpdateWorkspaceRequest $request, Workspace $workspace): WorkspaceResource
    {
        $workspace->update($request->validated());
        $workspace->loadCount('aiAgents');

        return new WorkspaceResource($workspace);
    }

    /**
     * Remove the specified workspace and its related records.
     */
    public function destroy(Workspace $workspace): Response
    {
        $workspace->delete();

        return response()->noContent();
    }
}
