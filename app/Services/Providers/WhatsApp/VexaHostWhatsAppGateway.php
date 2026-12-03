<?php

namespace App\Services\Providers\WhatsApp;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class VexaHostWhatsAppGateway implements WhatsAppGatewayInterface
{
    public function sendText(string $phoneNumber62, string $message): array
    {
        $startedAt = hrtime(true);
        $baseUrl = (string) config('services.vexahost_wa.base_url');
        $apiKey = (string) config('services.vexahost_wa.api_key');
        $timeout = (int) config('services.vexahost_wa.timeout', 10);

        if ($apiKey === '') {
            Log::info('[Rinciin Local WA Fallback]', [
                'to' => $phoneNumber62,
                'message' => $message,
            ]);

            return [
                'ok' => true,
                'message_id' => 'local_dev_'.uniqid(),
                'latency_ms' => 12,
                'error' => null,
            ];
        }

        try {
            $response = Http::timeout($timeout)
                ->withHeaders([
                    'X-Api-Key' => $apiKey,
                    'Accept' => 'application/json',
                ])
                ->post("{$baseUrl}/api/v1/messages/text", [
                    'to' => $phoneNumber62,
                    'message' => $message,
                ]);

            $latencyMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);

            if ($response->successful()) {
                $data = $response->json();

                return [
                    'ok' => true,
                    'message_id' => (string) ($data['data']['id'] ?? $data['id'] ?? $data['message_id'] ?? 'vexa_'.uniqid()),
                    'latency_ms' => $latencyMs,
                    'error' => null,
                ];
            }

            return [
                'ok' => false,
                'message_id' => null,
                'latency_ms' => $latencyMs,
                'error' => "HTTP {$response->status()}: ".mb_substr($response->body(), 0, 200),
            ];
        } catch (Throwable $e) {
            $latencyMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
            Log::warning('VexaHost WA Gateway error', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'message_id' => null,
                'latency_ms' => $latencyMs,
                'error' => $e->getMessage(),
            ];
        }
    }
}
