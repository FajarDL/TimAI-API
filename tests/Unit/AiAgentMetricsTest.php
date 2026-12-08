<?php

namespace Tests\Unit;

use App\Models\AiAgent;
use PHPUnit\Framework\TestCase;

class AiAgentMetricsTest extends TestCase
{
    public function test_calculates_tokens_and_cost_for_known_model(): void
    {
        $agent = new AiAgent(['model_name' => 'gpt-4o']);

        $metrics = $agent->calculateRunMetrics(1000, 500);

        $this->assertSame(1500, $metrics['total_tokens']);
        $this->assertSame(0.0075, $metrics['estimated_cost_usd']);
    }

    public function test_uses_default_rate_for_custom_model(): void
    {
        $agent = new AiAgent(['model_name' => 'custom-local-llm']);

        $metrics = $agent->calculateRunMetrics(1000, 1000);

        $this->assertSame(2000, $metrics['total_tokens']);
        $this->assertSame(0.004, $metrics['estimated_cost_usd']);
    }

    public function test_handles_zero_tokens_cleanly(): void
    {
        $agent = new AiAgent(['model_name' => 'gemini-2.5-flash']);

        $metrics = $agent->calculateRunMetrics(0, 0);

        $this->assertSame(0, $metrics['total_tokens']);
        $this->assertSame(0.0, $metrics['estimated_cost_usd']);
    }
}
