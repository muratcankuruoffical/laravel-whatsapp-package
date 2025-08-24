<?php

namespace MuratCanKuru\LaravelWhatsappPackage\Http\Controllers;

use MuratCanKuru\LaravelWhatsappPackage\Models\WhatsappSession;
use MuratCanKuru\LaravelWhatsappPackage\Models\WhatsappMessage;
use MuratCanKuru\LaravelWhatsappPackage\Services\WhatsappService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class WhatsappController extends Controller
{
    protected WhatsappService $whatsappService;

    public function __construct(WhatsappService $whatsappService)
    {
        $this->whatsappService = $whatsappService;
    }

    /**
     * Kullanıcının WhatsApp oturumlarını listele
     */
    public function index(): JsonResponse
    {
        $sessions = WhatsappSession::forUser(Auth::id())
            ->with(['messages' => function ($query) {
                $query->latest()->limit(10);
            }])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'sessions' => $sessions
        ]);
    }

    /**
     * Yeni WhatsApp oturumu başlat
     */
    public function createSession(): JsonResponse
    {
        $user = Auth::user();
        
        // Aktif oturum kontrolü
        $activeSession = WhatsappSession::forUser($user->id)
            ->active()
            ->whereIn('status', ['pending', 'authenticated', 'ready'])
            ->first();

        if ($activeSession) {
            return response()->json([
                'success' => false,
                'message' => 'Zaten aktif bir oturumunuz bulunuyor.',
                'session' => $activeSession
            ], 409);
        }

        // Yeni oturum oluştur
        $sessionId = 'session_' . $user->id . '_' . Str::random(10);
        
        $session = WhatsappSession::create([
            'user_id' => $user->id,
            'session_id' => $sessionId,
            'status' => 'pending'
        ]);

        // Node.js servisine oturum başlatma talebi gönder
        $result = $this->whatsappService->initializeSession($sessionId);

        if (!$result['success']) {
            $session->updateStatus('failed');
            return response()->json([
                'success' => false,
                'message' => 'Oturum başlatılamadı: ' . $result['error']
            ], 500);
        }

        return response()->json([
            'success' => true,
            'session' => $session,
            'message' => 'Oturum başlatıldı. QR kod bekleniyor...'
        ]);
    }

    /**
     * QR kod al
     */
    public function getQrCode(WhatsappSession $session): JsonResponse
    {
        if ($session->user_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Yetkisiz erişim'], 403);
        }

        if (!$session->qr_code) {
            return response()->json([
                'success' => false,
                'message' => 'QR kod henüz hazır değil'
            ]);
        }

        return response()->json([
            'success' => true,
            'qr_code' => $session->qr_code,
            'status' => $session->status
        ]);
    }

    /**
     * Oturum durumunu kontrol et
     */
    public function getSessionStatus(WhatsappSession $session): JsonResponse
    {
        if ($session->user_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Yetkisiz erişim'], 403);
        }

        return response()->json([
            'success' => true,
            'session' => $session->fresh(),
            'is_ready' => $session->isReady()
        ]);
    }

    /**
     * Mesaj gönder
     */
    public function sendMessage(Request $request, WhatsappSession $session): JsonResponse
    {
        if ($session->user_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Yetkisiz erişim'], 403);
        }

        if (!$session->isReady()) {
            return response()->json([
                'success' => false,
                'message' => 'WhatsApp oturumu hazır değil'
            ], 400);
        }

        $request->validate([
            'to' => 'required|string',
            'message' => 'required|string',
            'type' => 'in:text,media',
            'media_url' => 'required_if:type,media|url'
        ]);

        $result = $this->whatsappService->sendMessage(
            $session->session_id,
            $request->to,
            $request->message,
            $request->type ?? 'text',
            $request->media_url
        );

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Mesaj gönderilemedi: ' . $result['error']
            ], 500);
        }

        // Mesajı veritabanına kaydet
        $message = WhatsappMessage::create([
            'whatsapp_session_id' => $session->id,
            'message_id' => $result['message_id'],
            'from' => $session->phone_number,
            'to' => $request->to,
            'body' => $request->message,
            'type' => $request->type ?? 'text',
            'direction' => 'outgoing',
            'message_timestamp' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => $message,
            'whatsapp_response' => $result
        ]);
    }

    /**
     * Gelen mesajları listele
     */
    public function getMessages(WhatsappSession $session): JsonResponse
    {
        if ($session->user_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Yetkisiz erişim'], 403);
        }

        $messages = $session->messages()
            ->with(['whatsappSession'])
            ->latest('message_timestamp')
            ->paginate(50);

        return response()->json([
            'success' => true,
            'messages' => $messages
        ]);
    }

    /**
     * Belirli bir kişiyle olan mesajları getir
     */
    public function getChatMessages(WhatsappSession $session, string $contact): JsonResponse
    {
        if ($session->user_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Yetkisiz erişim'], 403);
        }

        $messages = $session->messages()
            ->where(function ($query) use ($contact) {
                $query->where('from', $contact)
                      ->orWhere('to', $contact);
            })
            ->latest('message_timestamp')
            ->paginate(50);

        return response()->json([
            'success' => true,
            'contact' => $contact,
            'messages' => $messages
        ]);
    }

    /**
     * Oturumu sonlandır
     */
    public function destroySession(WhatsappSession $session): JsonResponse
    {
        if ($session->user_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Yetkisiz erişim'], 403);
        }

        // Node.js servisine oturum sonlandırma talebi
        $this->whatsappService->destroySession($session->session_id);

        // Oturumu pasif yap
        $session->update([
            'is_active' => false,
            'status' => 'disconnected'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Oturum sonlandırıldı'
        ]);
    }

    /**
     * Webhook - Node.js servisinden gelen güncellemeler
     */
    public function webhook(Request $request): JsonResponse
    {
        $data = $request->all();
        
        switch ($data['event']) {
            case 'qr':
                $this->handleQrCode($data);
                break;
            case 'authenticated':
                $this->handleAuthenticated($data);
                break;
            case 'ready':
                $this->handleReady($data);
                break;
            case 'message':
                $this->handleIncomingMessage($data);
                break;
            case 'disconnected':
                $this->handleDisconnected($data);
                break;
        }

        return response()->json(['success' => true]);
    }

    private function handleQrCode(array $data): void
    {
        $session = WhatsappSession::where('session_id', $data['session_id'])->first();
        if ($session) {
            $session->setQrCode($data['qr']);
        }
    }

    private function handleAuthenticated(array $data): void
    {
        $session = WhatsappSession::where('session_id', $data['session_id'])->first();
        if ($session) {
            $session->updateStatus('authenticated');
        }
    }

    private function handleReady(array $data): void
    {
        $session = WhatsappSession::where('session_id', $data['session_id'])->first();
        if ($session) {
            $session->setReady($data['client_info'] ?? []);
        }
    }

    private function handleIncomingMessage(array $data): void
    {
        $session = WhatsappSession::where('session_id', $data['session_id'])->first();
        if (!$session) return;

        WhatsappMessage::create([
            'whatsapp_session_id' => $session->id,
            'message_id' => $data['message']['id'],
            'from' => $data['message']['from'],
            'to' => $data['message']['to'],
            'body' => $data['message']['body'],
            'type' => $data['message']['type'],
            'direction' => 'incoming',
            'is_group' => $data['message']['is_group'] ?? false,
            'group_name' => $data['message']['group_name'] ?? null,
            'media_data' => $data['message']['media_data'] ?? null,
            'message_timestamp' => $data['message']['timestamp']
        ]);
    }

    private function handleDisconnected(array $data): void
    {
        $session = WhatsappSession::where('session_id', $data['session_id'])->first();
        if ($session) {
            $session->updateStatus('disconnected');
        }
    }
}
