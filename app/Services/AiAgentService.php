<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class AiAgentService
{
    /**
     * Mengirim data kasus ke AI Agent.
     *
     * Endpoint dan format payload akan disesuaikan
     * setelah API FastAPI dari tim AI Agent tersedia.
     */
    public function analyze(array $payload): array
    {
        $baseUrl = config('services.ai_agent.url');

        if (empty($baseUrl)) {
            throw new RuntimeException(
                'URL AI Agent belum dikonfigurasi.'
            );
        }

        try {
            $response = Http::timeout(120)
                ->acceptJson()
                ->post(
                    rtrim($baseUrl, '/') . '/analyze',
                    $payload
                );

            if ($response->failed()) {
                Log::error('AI Agent request failed.', [
                    'status' => $response->status(),
                    'response' => $response->json(),
                ]);

                throw new RuntimeException(
                    'AI Agent gagal memproses analisis.'
                );
            }

            $result = $response->json();

            if (!is_array($result)) {
                throw new RuntimeException(
                    'Respons AI Agent tidak valid.'
                );
            }

            return $result;

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('AI Agent connection failed.', [
                'message' => $e->getMessage(),
            ]);

            throw new RuntimeException(
                'AI Agent tidak dapat dihubungi.'
            );
        }
    }
}
