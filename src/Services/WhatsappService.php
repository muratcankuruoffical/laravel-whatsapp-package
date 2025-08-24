<?php

namespace MuratCanKuru\LaravelWhatsappPackage\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappService
{
    protected string $nodeServiceUrl;
    protected string $apiKey;

    public function __construct()
    {
        $this->nodeServiceUrl = config('whatsapp.node_service_url', 'http://localhost:3001');
        $this->apiKey = config('whatsapp.api_key', 'your-secret-api-key');
    }

    /**
     * Node.js servisinde yeni oturum başlat
     */
    public function initializeSession(string $sessionId): array
    {
        try {
            $response = Http::timeout(30)
                ->withHeaders(['X-API-Key' => $this->apiKey])
                ->post("{$this->nodeServiceUrl}/api/sessions/initialize", [
                    'session_id' => $sessionId
                ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json()
                ];
            }

            return [
                'success' => false,
                'error' => 'Node servis yanıt vermedi: ' . $response->status()
            ];

        } catch (\Exception $e) {
            Log::error('WhatsApp service error:', ['error' => $e->getMessage()]);
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Mesaj gönder
     */
    public function sendMessage(
        string $sessionId, 
        string $to, 
        string $message, 
        string $type = 'text',
        ?string $mediaUrl = null
    ): array {
        try {
            $payload = [
                'session_id' => $sessionId,
                'to' => $to,
                'message' => $message,
                'type' => $type
            ];

            if ($type === 'media' && $mediaUrl) {
                $payload['media_url'] = $mediaUrl;
            }

            $response = Http::timeout(30)
                ->withHeaders(['X-API-Key' => $this->apiKey])
                ->post("{$this->nodeServiceUrl}/api/messages/send", $payload);

            if ($response->successful()) {
                $data = $response->json();
                return [
                    'success' => true,
                    'message_id' => $data['message_id'] ?? null,
                    'data' => $data
                ];
            }

            return [
                'success' => false,
                'error' => 'Mesaj gönderilemedi: ' . $response->body()
            ];

        } catch (\Exception $e) {
            Log::error('WhatsApp send message error:', ['error' => $e->getMessage()]);
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Oturum durumunu kontrol et
     */
    public function getSessionStatus(string $sessionId): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders(['X-API-Key' => $this->apiKey])
                ->get("{$this->nodeServiceUrl}/api/sessions/{$sessionId}/status");

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json()
                ];
            }

            return [
                'success' => false,
                'error' => 'Durum alınamadı: ' . $response->status()
            ];

        } catch (\Exception $e) {
            Log::error('WhatsApp get status error:', ['error' => $e->getMessage()]);
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Oturumu sonlandır
     */
    public function destroySession(string $sessionId): array
    {
        try {
            $response = Http::timeout(30)
                ->withHeaders(['X-API-Key' => $this->apiKey])
                ->delete("{$this->nodeServiceUrl}/api/sessions/{$sessionId}");

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json()
                ];
            }

            return [
                'success' => false,
                'error' => 'Oturum sonlandırılamadı: ' . $response->status()
            ];

        } catch (\Exception $e) {
            Log::error('WhatsApp destroy session error:', ['error' => $e->getMessage()]);
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Kişi listesini al
     */
    public function getContacts(string $sessionId): array
    {
        try {
            $response = Http::timeout(30)
                ->withHeaders(['X-API-Key' => $this->apiKey])
                ->get("{$this->nodeServiceUrl}/api/sessions/{$sessionId}/contacts");

            if ($response->successful()) {
                return [
                    'success' => true,
                    'contacts' => $response->json()['contacts'] ?? []
                ];
            }

            return [
                'success' => false,
                'error' => 'Kişiler alınamadı: ' . $response->status()
            ];

        } catch (\Exception $e) {
            Log::error('WhatsApp get contacts error:', ['error' => $e->getMessage()]);
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Grup listesini al
     */
    public function getChats(string $sessionId): array
    {
        try {
            $response = Http::timeout(30)
                ->withHeaders(['X-API-Key' => $this->apiKey])
                ->get("{$this->nodeServiceUrl}/api/sessions/{$sessionId}/chats");

            if ($response->successful()) {
                return [
                    'success' => true,
                    'chats' => $response->json()['chats'] ?? []
                ];
            }

            return [
                'success' => false,
                'error' => 'Sohbetler alınamadı: ' . $response->status()
            ];

        } catch (\Exception $e) {
            Log::error('WhatsApp get chats error:', ['error' => $e->getMessage()]);
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Medya indir
     */
    public function downloadMedia(string $sessionId, string $messageId): array
    {
        try {
            $response = Http::timeout(60)
                ->withHeaders(['X-API-Key' => $this->apiKey])
                ->get("{$this->nodeServiceUrl}/api/messages/{$messageId}/media", [
                    'session_id' => $sessionId
                ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json()
                ];
            }

            return [
                'success' => false,
                'error' => 'Medya indirilemedi: ' . $response->status()
            ];

        } catch (\Exception $e) {
            Log::error('WhatsApp download media error:', ['error' => $e->getMessage()]);
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Node.js servisinin durumunu kontrol et
     */
    public function checkServiceHealth(): array
    {
        try {
            $response = Http::timeout(5)
                ->get("{$this->nodeServiceUrl}/health");

            return [
                'success' => $response->successful(),
                'status' => $response->successful() ? 'online' : 'offline',
                'response_time' => $response->transferStats->getTransferTime() ?? 0
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'status' => 'offline',
                'error' => $e->getMessage()
            ];
        }
    }
}
