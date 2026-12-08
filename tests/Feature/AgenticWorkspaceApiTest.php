<?php

namespace Tests\Feature;

use App\Models\AgentRun;
use App\Models\AiAgent;
use App\Models\Workspace;
use Database\Seeders\AgenticWorkspaceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgenticWorkspaceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_workspace_crud_and_pagination(): void
    {
        $createResponse = $this->postJson('/api/workspaces', [
            'name' => 'Riset Kampus',
            'owner_name' => 'Andi',
            'description' => 'Workspace tugas akhir',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.name', 'Riset Kampus')
            ->assertJsonPath('data.owner_name', 'Andi');

        $workspaceId = $createResponse->json('data.id');

        // Duplicate workspace name should fail validation.
        $this->postJson('/api/workspaces', [
            'name' => 'Riset Kampus',
            'owner_name' => 'Budi',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        // Create second workspace to test pagination.
        Workspace::create([
            'name' => 'Proyek Pribadi',
            'owner_name' => 'Andi',
        ]);

        $this->getJson('/api/workspaces?per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2);

        $this->getJson("/api/workspaces/{$workspaceId}")
            ->assertOk()
            ->assertJsonPath('data.id', $workspaceId)
            ->assertJsonStructure(['data' => ['id', 'name', 'owner_name', 'ai_agents_count', 'ai_agents']]);

        // Update keeping the same name should succeed.
        $this->putJson("/api/workspaces/{$workspaceId}", [
            'name' => 'Riset Kampus',
            'owner_name' => 'Andi Wijaya',
        ])->assertOk()
            ->assertJsonPath('data.owner_name', 'Andi Wijaya');

        $this->deleteJson("/api/workspaces/{$workspaceId}")
            ->assertNoContent();

        $this->assertDatabaseMissing('workspaces', ['id' => $workspaceId]);
    }

    public function test_ai_agent_crud_and_filtering(): void
    {
        $workspace = Workspace::create([
            'name' => 'Coding Lab',
            'owner_name' => 'Siti',
        ]);

        $createResponse = $this->postJson('/api/ai-agents', [
            'workspace_id' => $workspace->id,
            'name' => 'PHP Debugger',
            'role' => 'coder',
            'model_name' => 'gemini-2.5-flash',
            'system_prompt' => 'Find bugs in Laravel code.',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.name', 'PHP Debugger')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.workspace.name', 'Coding Lab');

        $agentId = $createResponse->json('data.id');

        AiAgent::create([
            'workspace_id' => $workspace->id,
            'name' => 'Old Agent',
            'role' => 'writer',
            'model_name' => 'gpt-4o',
            'is_active' => false,
        ]);

        $this->getJson('/api/ai-agents?is_active=true')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $agentId);

        $this->getJson('/api/ai-agents?is_active=invalid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['is_active']);

        $this->patchJson("/api/ai-agents/{$agentId}", [
            'is_active' => false,
            'role' => 'reviewer',
        ])->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.role', 'reviewer');

        $this->getJson("/api/ai-agents/{$agentId}")
            ->assertOk()
            ->assertJsonStructure(['data' => ['id', 'workspace', 'agent_runs']]);

        $this->deleteJson("/api/ai-agents/{$agentId}")
            ->assertNoContent();
    }

    public function test_agent_run_calculates_metrics_and_enforces_active_agent_rule(): void
    {
        $workspace = Workspace::create([
            'name' => 'Analytics Workspace',
            'owner_name' => 'Rina',
        ]);

        $activeAgent = AiAgent::create([
            'workspace_id' => $workspace->id,
            'name' => 'Data Analyst',
            'role' => 'analyst',
            'model_name' => 'gpt-4o',
            'is_active' => true,
        ]);

        $inactiveAgent = AiAgent::create([
            'workspace_id' => $workspace->id,
            'name' => 'Archived Bot',
            'role' => 'writer',
            'model_name' => 'gpt-4o',
            'is_active' => false,
        ]);

        // Inactive agent must be rejected with 422.
        $this->postJson('/api/agent-runs', [
            'ai_agent_id' => $inactiveAgent->id,
            'prompt_input' => 'Write summary',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['ai_agent_id']);

        // Client spoofed total_tokens / estimated_cost_usd should be overridden by server math.
        $createResponse = $this->postJson('/api/agent-runs', [
            'ai_agent_id' => $activeAgent->id,
            'prompt_input' => 'Analyze Q4 metrics',
            'response_output' => 'Revenue grew 15%.',
            'input_tokens' => 1000,
            'output_tokens' => 500,
            'total_tokens' => 999999,
            'estimated_cost_usd' => 999,
            'status' => AgentRun::STATUS_COMPLETED,
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.total_tokens', 1500)
            ->assertJsonPath('data.estimated_cost_usd', 0.0075)
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.ai_agent.workspace.name', 'Analytics Workspace');

        $runId = $createResponse->json('data.id');

        // Deactivate the agent later; updating the existing run's output/tokens should still work.
        $activeAgent->update(['is_active' => false]);

        $this->patchJson("/api/agent-runs/{$runId}", [
            'output_tokens' => 1000,
        ])->assertOk()
            ->assertJsonPath('data.total_tokens', 2000)
            ->assertJsonPath('data.estimated_cost_usd', 0.0125);

        // Filtering by status & invalid filter validation.
        $this->getJson('/api/agent-runs?status=completed')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/agent-runs?status=unknown')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        // Reassigning a run to another inactive agent must fail with 422.
        $this->patchJson("/api/agent-runs/{$runId}", [
            'ai_agent_id' => $inactiveAgent->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['ai_agent_id']);

        $this->deleteJson("/api/agent-runs/{$runId}")
            ->assertNoContent();
    }

    public function test_api_returns_json_404_even_without_accept_header(): void
    {
        $response = $this->get('/api/workspaces/99999');

        $response->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }

    public function test_seeder_populates_sample_data_idempotently(): void
    {
        $this->seed(AgenticWorkspaceSeeder::class);
        $this->seed(AgenticWorkspaceSeeder::class);

        $this->assertDatabaseCount('workspaces', 3);
        $this->assertDatabaseCount('ai_agents', 6);
        $this->assertDatabaseCount('agent_runs', 8);
    }
}
