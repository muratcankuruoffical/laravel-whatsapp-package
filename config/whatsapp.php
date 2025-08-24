<?php

return [

    /*
    |--------------------------------------------------------------------------
    | WhatsApp Web.js Integration Configuration
    |--------------------------------------------------------------------------
    */

    // Node.js bridge service URL
    'node_service_url' => env('WHATSAPP_NODE_SERVICE_URL', 'http://localhost:3001'),

    // API key for secure communication between Laravel and Node.js
    'api_key' => env('WHATSAPP_API_KEY', 'your-secret-api-key'),

    // Maximum concurrent sessions per user
    'max_sessions_per_user' => env('WHATSAPP_MAX_SESSIONS_PER_USER', 1),

    // Session timeout in minutes
    'session_timeout' => env('WHATSAPP_SESSION_TIMEOUT', 60 * 24), // 24 hours

    // Auto-cleanup inactive sessions
    'auto_cleanup_sessions' => env('WHATSAPP_AUTO_CLEANUP', true),

    // Webhook configuration
    'webhook' => [
        'enabled' => env('WHATSAPP_WEBHOOK_ENABLED', true),
        'timeout' => env('WHATSAPP_WEBHOOK_TIMEOUT', 30),
        'retry_attempts' => env('WHATSAPP_WEBHOOK_RETRY', 3),
    ],

    // Message storage configuration
    'message_storage' => [
        'enabled' => env('WHATSAPP_STORE_MESSAGES', true),
        'store_media' => env('WHATSAPP_STORE_MEDIA', true),
        'media_path' => env('WHATSAPP_MEDIA_PATH', 'whatsapp/media'),
        'cleanup_after_days' => env('WHATSAPP_CLEANUP_DAYS', 30),
    ],

    // Rate limiting
    'rate_limits' => [
        'messages_per_minute' => env('WHATSAPP_RATE_LIMIT_MESSAGES', 10),
        'sessions_per_hour' => env('WHATSAPP_RATE_LIMIT_SESSIONS', 5),
    ],

    // Supported media types
    'supported_media_types' => [
        'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'video' => ['mp4', 'avi', 'mov', 'wmv'],
        'audio' => ['mp3', 'wav', 'ogg', 'm4a'],
        'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'],
    ],

    // Maximum file sizes (in MB)
    'max_file_sizes' => [
        'image' => env('WHATSAPP_MAX_IMAGE_SIZE', 16),
        'video' => env('WHATSAPP_MAX_VIDEO_SIZE', 64),
        'audio' => env('WHATSAPP_MAX_AUDIO_SIZE', 16),
        'document' => env('WHATSAPP_MAX_DOCUMENT_SIZE', 100),
    ],

    // Features
    'features' => [
        'auto_reply' => env('WHATSAPP_AUTO_REPLY', false),
        'message_encryption' => env('WHATSAPP_ENCRYPT_MESSAGES', false),
        'backup_sessions' => env('WHATSAPP_BACKUP_SESSIONS', true),
        'analytics' => env('WHATSAPP_ANALYTICS', true),
    ],

    // Logging
    'logging' => [
        'enabled' => env('WHATSAPP_LOGGING', true),
        'level' => env('WHATSAPP_LOG_LEVEL', 'info'),
        'channel' => env('WHATSAPP_LOG_CHANNEL', 'whatsapp'),
    ],

];
