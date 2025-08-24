<?php

namespace MuratCanKuru\LaravelWhatsappPackage\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array initializeSession(string $sessionId)
 * @method static array sendMessage(string $sessionId, string $to, string $message, string $type = 'text', ?string $mediaUrl = null)
 * @method static array getSessionStatus(string $sessionId)
 * @method static array destroySession(string $sessionId)
 * @method static array getContacts(string $sessionId)
 * @method static array getChats(string $sessionId)
 * @method static array downloadMedia(string $sessionId, string $messageId)
 * @method static array checkServiceHealth()
 *
 * @see \MuratCanKuru\LaravelWhatsappPackage\Services\WhatsappService
 */
class Whatsapp extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'whatsapp';
    }
}
