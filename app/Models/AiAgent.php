<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiAgent extends Model
{
    /**
     * Estimated USD cost per 1,000 tokens for common AI models.
     *
     * @var array<string, array{input: float, output: float}>
     */
    public const MODEL_TOKEN_RATES = [
        'gemini-2.5-flash' => ['input' => 0.00015, 'output' => 0.00060],
        'gemini-2.5-pro' => ['input' => 0.00125, 'output' => 0.00500],
        'gpt-4o' => ['input' => 0.00250, 'output' => 0.01000],
        'claude-sonnet-4' => ['input' => 0.00300, 'output' => 0.01500],
    ];

    /**
     * Fallback USD rate per 1,000 tokens when model_name is custom.
     *
     * @var array{input: float, output: float}
     */
    public const DEFAULT_TOKEN_RATE = [
        'input' => 0.00100,
        'output' => 0.00300,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'workspace_id',
        'name',
        'role',
        'model_name',
        'system_prompt',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the workspace that owns this agent.
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * Get all execution runs performed by this agent.
     */
    public function agentRuns(): HasMany
    {
        return $this->hasMany(AgentRun::class);
    }

    /**
     * Compute total tokens and estimated USD cost for a run on this agent's model.
     *
     * @return array{total_tokens: int, estimated_cost_usd: float}
     */
    public function calculateRunMetrics(int $inputTokens, int $outputTokens): array
    {
        $rate = self::MODEL_TOKEN_RATES[$this->model_name] ?? self::DEFAULT_TOKEN_RATE;
        $inputCost = ($inputTokens / 1000) * $rate['input'];
        $outputCost = ($outputTokens / 1000) * $rate['output'];

        return [
            'total_tokens' => $inputTokens + $outputTokens,
            'estimated_cost_usd' => round($inputCost + $outputCost, 6),
        ];
    }
}
