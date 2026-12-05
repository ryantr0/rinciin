<?php

namespace App\Services\Providers\WhatsApp;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class VexaHostWhatsAppGateway implements WhatsAppGatewayInterface
{
    /**
     * Resolusi konfigurasi WA Gateway (Admin Panel AppSetting diprioritaskan, lalu fallback .env).
     *
     * @return array{
     *     base_url: string,
     *     api_key: string,
     *     has_api_key: bool,
     *     masked_api_key: ?string,
     *     sender_label: string,
     *     timeout: int,
     *     key_mode: string
     * }
     */
    public function resolvedConfig(): array
    {
        $savedUrl = trim((string) AppSetting::getValue('vexahost_wa_url', ''));
        $baseUrl = rtrim($savedUrl !== '' ? $savedUrl : (string) config('services.vexahost_wa.base_url', 'https://wa.vexahostcloud.my.id'), '/');

        $savedSender = trim((string) AppSetting::getValue('vexahost_wa_sender', ''));
        $senderLabel = $savedSender !== '' ? $savedSender : (string) config('services.vexahost_wa.sender_label', '+62 819-9864-0246');

        $savedTimeout = (int) AppSetting::getValue('vexahost_wa_timeout', 0);
        $timeout = $savedTimeout >= 3 ? min(30, $savedTimeout) : (int) config('services.vexahost_wa.timeout', 10);

        $keyMode = (string) AppSetting::getValue('vexahost_wa_key_mode', 'env');
        $apiKey = '';

        if ($keyMode === 'custom') {
            $enc = (string) AppSetting::getValue('vexahost_wa_api_key_enc', '');
            if ($enc !== '') {
                try {
                    $apiKey = trim((string) Crypt::decryptString($enc));
                } catch (Throwable) {
                    $apiKey = '';
                }
            }
        } elseif ($keyMode !== 'disabled') {
            $apiKey = trim((string) config('services.vexahost_wa.api_key', ''));
        }

        $masked = null;
        if ($apiKey !== '') {
            $tail = strlen($apiKey) > 4 ? substr($apiKey, -4) : $apiKey;
            $masked = '••••••••'.$tail;
        }

        return [
            'base_url' => $baseUrl,
            'api_key' => $apiKey,
            'has_api_key' => $apiKey !== '',
            'masked_api_key' => $masked,
            'sender_label' => $senderLabel,
            'timeout' => $timeout,
            'key_mode' => $keyMode,
        ];
    }

    public function isConfigured(): bool
    {
        $cfg = $this->resolvedConfig();

        return $cfg['base_url'] !== '' && $cfg['api_key'] !== '';
    }

    public function sendText(string $phoneNumber62, string $message): array
    {
        $startedAt = hrtime(true);
        $cfg = $this->resolvedConfig();
        $baseUrl = $cfg['base_url'];
        $apiKey = $cfg['api_key'];
        $timeout = $cfg['timeout'];

        if ($apiKey === '' || $baseUrl === '') {
            return [
                'ok' => false,
                'message_id' => null,
                'latency_ms' => 0,
                'error' => 'API Key WA Gateway belum diatur di Admin Panel.',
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
