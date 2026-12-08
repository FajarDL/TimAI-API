<?php

namespace Database\Seeders;

use App\Models\AgentRun;
use App\Models\AiAgent;
use App\Models\Workspace;
use Illuminate\Database\Seeder;

class AgenticWorkspaceSeeder extends Seeder
{
    /**
     * Seed sample workspaces, AI agents, and agent execution runs.
     */
    public function run(): void
    {
        $workspaces = [
            [
                'name' => 'Tugas Kuliah Informatika',
                'owner_name' => 'Mahasiswa Pemweb',
                'description' => 'Ruang kerja AI untuk membantu riset materi, koding Laravel, dan review tugas kuliah.',
                'agents' => [
                    [
                        'name' => 'Laravel Code Mentor',
                        'role' => 'coder',
                        'model_name' => 'gemini-2.5-flash',
                        'system_prompt' => 'Bantu jelaskan konsep Laravel, migrasi database, dan REST API dengan bahasa sederhana.',
                        'is_active' => true,
                        'runs' => [
                            [
                                'prompt_input' => 'Jelaskan perbedaan PUT dan PATCH pada REST API Laravel.',
                                'response_output' => 'PUT digunakan untuk memperbarui seluruh data resource, sedangkan PATCH hanya mengubah sebagian field.',
                                'input_tokens' => 120,
                                'output_tokens' => 260,
                                'status' => AgentRun::STATUS_COMPLETED,
                            ],
                            [
                                'prompt_input' => 'Buatkan contoh validasi FormRequest untuk tabel ai_agents.',
                                'response_output' => 'Gunakan class StoreAiAgentRequest dengan method rules() dan authorize(): true.',
                                'input_tokens' => 150,
                                'output_tokens' => 340,
                                'status' => AgentRun::STATUS_COMPLETED,
                            ],
                        ],
                    ],
                    [
                        'name' => 'Jurnal Summarizer',
                        'role' => 'researcher',
                        'model_name' => 'gemini-2.5-pro',
                        'system_prompt' => 'Ringkas jurnal ilmiah menjadi poin-poin inti beserta kesimpulan.',
                        'is_active' => true,
                        'runs' => [
                            [
                                'prompt_input' => 'Rangkum paper arsitektur microservices untuk aplikasi skala menengah.',
                                'response_output' => null,
                                'input_tokens' => 800,
                                'output_tokens' => 0,
                                'status' => AgentRun::STATUS_RUNNING,
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Content Studio UMKM',
                'owner_name' => 'Tim Kreatif',
                'description' => 'Workspace untuk pembuatan copywriting promosi, ide konten, dan analisis audiens.',
                'agents' => [
                    [
                        'name' => 'Copywriter Bot',
                        'role' => 'writer',
                        'model_name' => 'gpt-4o',
                        'system_prompt' => 'Tulis caption promosi singkat yang ramah, persuasif, dan cocok untuk media sosial.',
                        'is_active' => true,
                        'runs' => [
                            [
                                'prompt_input' => 'Buat 3 caption Instagram untuk promo kopi susu akhir pekan.',
                                'response_output' => '1. Akhir pekan makin nikmat bareng kopi susu gula aren! 2. Buy 1 Get 1 khusus Sabtu-Minggu...',
                                'input_tokens' => 95,
                                'output_tokens' => 210,
                                'status' => AgentRun::STATUS_COMPLETED,
                            ],
                            [
                                'prompt_input' => 'Buat script video pendek 30 detik pengenalan produk baru.',
                                'response_output' => null,
                                'input_tokens' => 110,
                                'output_tokens' => 0,
                                'status' => AgentRun::STATUS_PENDING,
                            ],
                        ],
                    ],
                    [
                        'name' => 'Legacy Translator',
                        'role' => 'translator',
                        'model_name' => 'claude-sonnet-4',
                        'system_prompt' => 'Terjemahkan materi promosi dari Bahasa Indonesia ke Bahasa Inggris.',
                        'is_active' => false,
                        'runs' => [
                            [
                                'prompt_input' => 'Terjemahkan deskripsi katalog produk ke Bahasa Inggris.',
                                'response_output' => 'Failed due to quota timeout.',
                                'input_tokens' => 240,
                                'output_tokens' => 18,
                                'status' => AgentRun::STATUS_FAILED,
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Data & Product Analytics',
                'owner_name' => 'Tim Produk',
                'description' => 'Workspace analisis feedback pengguna dan laporan mingguan.',
                'agents' => [
                    [
                        'name' => 'Feedback Analyst',
                        'role' => 'analyst',
                        'model_name' => 'claude-sonnet-4',
                        'system_prompt' => 'Kelompokkan ulasan pengguna menjadi sentimen positif, netral, dan negatif.',
                        'is_active' => true,
                        'runs' => [
                            [
                                'prompt_input' => 'Analisis 50 ulasan aplikasi versi 2.1 minggu ini.',
                                'response_output' => '72% positif (fitur cepat), 18% netral, 10% negatif (bug login OTP).',
                                'input_tokens' => 1400,
                                'output_tokens' => 420,
                                'status' => AgentRun::STATUS_COMPLETED,
                            ],
                        ],
                    ],
                    [
                        'name' => 'QA Test Planner',
                        'role' => 'reviewer',
                        'model_name' => 'gemini-2.5-flash',
                        'system_prompt' => 'Susun skenario pengujian API termasuk kasus positif dan validasi gagal.',
                        'is_active' => true,
                        'runs' => [
                            [
                                'prompt_input' => 'Buatkan checklist pengujian Postman untuk endpoint /api/agent-runs.',
                                'response_output' => 'Uji GET list pagination, POST valid, POST agent nonaktif (422), GET 404, DELETE 204.',
                                'input_tokens' => 180,
                                'output_tokens' => 290,
                                'status' => AgentRun::STATUS_COMPLETED,
                            ],
                        ],
                    ],
                ],
            ],
        ];

        foreach ($workspaces as $workspaceData) {
            $agents = $workspaceData['agents'];
            unset($workspaceData['agents']);

            $workspace = Workspace::firstOrCreate(
                ['name' => $workspaceData['name']],
                $workspaceData
            );

            if ($workspace->aiAgents()->exists()) {
                continue;
            }

            foreach ($agents as $agentData) {
                $runs = $agentData['runs'];
                unset($agentData['runs']);

                /** @var AiAgent $agent */
                $agent = $workspace->aiAgents()->create($agentData);

                foreach ($runs as $runData) {
                    $metrics = $agent->calculateRunMetrics(
                        $runData['input_tokens'],
                        $runData['output_tokens']
                    );

                    $agent->agentRuns()->create(array_merge($runData, $metrics));
                }
            }
        }
    }
}
