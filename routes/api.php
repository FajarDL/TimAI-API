<?php

use App\Http\Controllers\Api\AgentRunController;
use App\Http\Controllers\Api\AiAgentController;
use App\Http\Controllers\Api\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::apiResource('workspaces', WorkspaceController::class);
Route::apiResource('ai-agents', AiAgentController::class);
Route::apiResource('agent-runs', AgentRunController::class);
