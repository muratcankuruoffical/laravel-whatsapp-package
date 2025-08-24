# Laravel WhatsApp Web.js Package

[![Latest Version on Packagist](https://img.shields.io/packagist/v/muratcankuru/laravel-whatsapp-package.svg?style=flat-square)](https://packagist.org/packages/muratcankuru/laravel-whatsapp-package)
[![Total Downloads](https://img.shields.io/packagist/dt/muratcankuru/laravel-whatsapp-package.svg?style=flat-square)](https://packagist.org/packages/muratcankuru/laravel-whatsapp-package)
[![License](https://img.shields.io/packagist/l/muratcankuru/laravel-whatsapp-package.svg?style=flat-square)](https://packagist.org/packages/muratcankuru/laravel-whatsapp-package)

Laravel için WhatsApp Web.js entegrasyonu sağlayan kapsamlı bir paket. Kullanıcı bazlı oturumlar, mesaj yönetimi ve gerçek zamanlı iletişim özelliklerini Laravel projenize kolayca entegre edin.

## ✨ Özellikler

- 🚀 **Kolay Kurulum** - Tek komutla kurulum ve yapılandırma
- 👥 **Kullanıcı Bazlı Oturumlar** - Her kullanıcı kendi WhatsApp hesabını bağlayabilir
- 📱 **QR Kod Entegrasyonu** - Web arayüzünde QR kod gösterimi
- 💬 **Tam Mesaj Desteği** - Text, medya, sticker, konum mesajları
- 🔄 **Gerçek Zamanlı Senkronizasyon** - Webhook sistemi ile anlık güncellemeler
- 🗄️ **Veritabanı Entegrasyonu** - Tüm mesajlar ve oturumlar otomatik kaydedilir
- 🛡️ **Güvenlik** - API key koruması ve rate limiting
- 📊 **Monitoring** - Sağlık kontrolü ve istatistik komutları
- 🧪 **Test Edilmiş** - Kapsamlı test coverage

## 📋 Gereksinimler

- PHP 8.1+
- Laravel 10.0+ veya 11.0+
- Node.js 18+
- MySQL/PostgreSQL/SQLite

## 🚀 Kurulum

### 1. Composer ile Paketi Yükleyin

```bash
composer require muratcankuru/laravel-whatsapp-package
```

### 2. Yapılandırma Dosyasını Yayınlayın

```bash
php artisan vendor:publish --tag=whatsapp-config
```

### 3. Migration'ları Çalıştırın

```bash
php artisan migrate
```

### 4. WhatsApp Bridge Servisini Kurun

```bash
php artisan whatsapp:install-bridge
```

Bu komut:
- Node.js bridge servisini `whatsapp-bridge/` klasörüne kurar
- Gerekli `.env` dosyasını oluşturur
- API key'i otomatik generate eder

### 5. Node.js Bağımlılıklarını Yükleyin

```bash
cd whatsapp-bridge
npm install
```

### 6. Environment Ayarları

#### Laravel (.env)
```env
# WhatsApp Configuration
WHATSAPP_NODE_SERVICE_URL=http://localhost:3001
WHATSAPP_API_KEY=whatsapp_your_generated_api_key
WHATSAPP_MAX_SESSIONS_PER_USER=1
```

#### Node.js Bridge (.env)
Bridge kurulumu sırasında otomatik oluşturulur, gerekirse düzenleyebilirsiniz.

### 7. Servisleri Başlatın

```bash
# Laravel servisi
php artisan serve

# Node.js bridge servisi (ayrı terminal)
cd whatsapp-bridge
npm start

# Veya production için PM2 ile
npm run pm2:start
```

## 📖 Kullanım

### Temel Kullanım

```php
use YourName\LaravelWhatsappWebjs\Facades\Whatsapp;
use YourName\LaravelWhatsappWebjs\Models\WhatsappSession;

// Yeni oturum oluştur
$session = WhatsappSession::create([
    'user_id' => auth()->id(),
    'session_id' => 'unique_session_id',
    'status' => 'pending'
]);

// Oturum başlat
$result = Whatsapp::initializeSession($session->session_id);

// Mesaj gönder (oturum hazır olduktan sonra)
$result = Whatsapp::sendMessage(
    $session->session_id,
    '905551234567@c.us',
    'Merhaba!',
    'text'
);
```

### API Endpoints

Paket otomatik olarak aşağıdaki API endpoint'lerini ekler:

```php
// Oturum yönetimi
POST   /api/whatsapp/sessions              // Yeni oturum oluştur
GET    /api/whatsapp/sessions              // Oturumları listele
GET    /api/whatsapp/sessions/{id}/status  // Oturum durumu
GET    /api/whatsapp/sessions/{id}/qr      // QR kod al
DELETE /api/whatsapp/sessions/{id}         // Oturum sil

// Mesaj yönetimi
GET    /api/whatsapp/sessions/{id}/messages           // Mesajları listele
POST   /api/whatsapp/sessions/{id}/messages           // Mesaj gönder
GET    /api/whatsapp/sessions/{id}/chats/{contact}/messages  // Kişi mesajları

// Webhook (Node.js için)
POST   /api/whatsapp/webhook               // Bridge'den gelen veriler
```

### Frontend Entegrasyonu

#### Vue.js Örneği

```javascript
// WhatsApp oturumu başlat
async function startWhatsAppSession() {
    try {
        // Yeni oturum oluştur
        const sessionResponse = await axios.post('/api/whatsapp/sessions');
        const session = sessionResponse.data.session;
        
        // QR kod kontrolü başlat
        const qrInterval = setInterval(async () => {
            const qrResponse = await axios.get(`/api/whatsapp/sessions/${session.id}/qr`);
            
            if (qrResponse.data.qr_code) {
                // QR kodu göster
                document.getElementById('qr-code').innerHTML = 
                    `<img src="${qrResponse.data.qr_code}" alt="WhatsApp QR Code">`;
            }
            
            if (qrResponse.data.status === 'ready') {
                clearInterval(qrInterval);
                console.log('WhatsApp oturumu hazır!');
                hideQrCode();
                loadMessages(session.id);
            }
        }, 2000);
        
    } catch (error) {
        console.error('Oturum başlatılamadı:', error);
    }
}

// Mesaj gönder
async function sendMessage(sessionId, to, message) {
    try {
        const response = await axios.post(`/api/whatsapp/sessions/${sessionId}/messages`, {
            to: to,
            message: message,
            type: 'text'
        });
        
        console.log('Mesaj gönderildi:', response.data);
        return response.data;
    } catch (error) {
        console.error('Mesaj gönderilemedi:', error);
        throw error;
    }
}

// Mesajları yükle
async function loadMessages(sessionId) {
    try {
        const response = await axios.get(`/api/whatsapp/sessions/${sessionId}/messages`);
        const messages = response.data.messages.data;
        
        // Mesajları listele
        displayMessages(messages);
    } catch (error) {
        console.error('Mesajlar yüklenemedi:', error);
    }
}
```

#### React Örneği

```jsx
import { useState, useEffect } from 'react';
import axios from 'axios';

function WhatsAppComponent() {
    const [session, setSession] = useState(null);
    const [qrCode, setQrCode] = useState(null);
    const [status, setStatus] = useState('idle');
    const [messages, setMessages] = useState([]);

    const startSession = async () => {
        try {
            setStatus('initializing');
            const response = await axios.post('/api/whatsapp/sessions');
            setSession(response.data.session);
            pollQrCode(response.data.session.id);
        } catch (error) {
            console.error('Session başlatılamadı:', error);
            setStatus('error');
        }
    };

    const pollQrCode = async (sessionId) => {
        const interval = setInterval(async () => {
            try {
                const response = await axios.get(`/api/whatsapp/sessions/${sessionId}/qr`);
                
                if (response.data.qr_code) {
                    setQrCode(response.data.qr_code);
                    setStatus('waiting_qr');
                }
                
                if (response.data.status === 'ready') {
                    clearInterval(interval);
                    setStatus('ready');
                    setQrCode(null);
                    loadMessages(sessionId);
                }
            } catch (error) {
                console.error('QR kontrolü hatası:', error);
            }
        }, 2000);
    };

    const sendMessage = async (to, message) => {
        try {
            await axios.post(`/api/whatsapp/sessions/${session.id}/messages`, {
                to,
                message,
                type: 'text'
            });
            loadMessages(session.id); // Mesajları yenile
        } catch (error) {
            console.error('Mesaj gönderilemedi:', error);
        }
    };

    const loadMessages = async (sessionId) => {
        try {
            const response = await axios.get(`/api/whatsapp/sessions/${sessionId}/messages`);
            setMessages(response.data.messages.data);
        } catch (error) {
            console.error('Mesajlar yüklenemedi:', error);
        }
    };

    return (
        <div className="whatsapp-component">
            {status === 'idle' && (
                <button onClick={startSession}>WhatsApp Bağlantısı Başlat</button>
            )}
            
            {status === 'waiting_qr' && qrCode && (
                <div className="qr-code">
                    <h3>WhatsApp QR Kod</h3>
                    <img src={qrCode} alt="WhatsApp QR Code" />
                    <p>Telefonunuzla bu kodu taratın</p>
                </div>
            )}
            
            {status === 'ready' && (
                <div className="chat-interface">
                    <h3>WhatsApp Hazır!</h3>
                    {/* Chat arayüzünüz buraya */}
                </div>
            )}
        </div>
    );
}

export default WhatsAppComponent;
```

## 🎯 Model Kullanımı

### WhatsApp Oturumu

```php
use YourName\LaravelWhatsappWebjs\Models\WhatsappSession;

// Kullanıcının aktif oturumunu bul
$session = WhatsappSession::forUser(auth()->id())
    ->active()
    ->first();

// Oturum durumunu kontrol et
if ($session && $session->isReady()) {
    // Mesaj gönderebilirsiniz
}

// Oturum durumunu güncelle
$session->updateStatus('ready', [
    'phone' => '905551234567',
    'name' => 'Kullanıcı Adı'
]);

// QR kod kaydet
$session->setQrCode($qrCodeBase64);
```

### WhatsApp Mesajları

```php
use YourName\LaravelWhatsappWebjs\Models\WhatsappMessage;

// Gelen mesajları listele
$incomingMessages = WhatsappMessage::where('whatsapp_session_id', $session->id)
    ->incoming()
    ->latest()
    ->get();

// Belirli bir kişiden gelen mesajlar
$contactMessages = WhatsappMessage::where('whatsapp_session_id', $session->id)
    ->fromContact('905551234567@c.us')
    ->get();

// Okunmamış mesajlar
$unreadMessages = WhatsappMessage::where('whatsapp_session_id', $session->id)
    ->unread()
    ->get();

// Mesajı okundu olarak işaretle
$message->markAsRead();
```

## 🛠️ Artisan Komutları

Paket aşağıdaki Artisan komutlarını sağlar:

### Bridge Kurulumu
```bash
php artisan whatsapp:install-bridge
php artisan whatsapp:install-bridge --force  # Mevcut dosyaları üzerine yaz
```

### Sağlık Kontrolü
```bash
php artisan whatsapp:health-check
php artisan whatsapp:health-check --detailed
```

### Oturum Temizleme
```bash
php artisan whatsapp:cleanup-sessions
php artisan whatsapp:cleanup-sessions --days=3 --force
```

## ⚙️ Yapılandırma

`config/whatsapp.php` dosyasında mevcut tüm ayarlar:

```php
return [
    // Node.js bridge service URL
    'node_service_url' => env('WHATSAPP_NODE_SERVICE_URL', 'http://localhost:3001'),

    // API güvenlik anahtarı
    'api_key' => env('WHATSAPP_API_KEY', 'your-secret-api-key'),

    // Kullanıcı başına maksimum oturum sayısı
    'max_sessions_per_user' => env('WHATSAPP_MAX_SESSIONS_PER_USER', 1),

    // Oturum timeout süresi (dakika)
    'session_timeout' => env('WHATSAPP_SESSION_TIMEOUT', 60 * 24),

    // Otomatik temizleme
    'auto_cleanup_sessions' => env('WHATSAPP_AUTO_CLEANUP', true),

    // Rate limiting
    'rate_limits' => [
        'messages_per_minute' => env('WHATSAPP_RATE_LIMIT_MESSAGES', 10),
        'sessions_per_hour' => env('WHATSAPP_RATE_LIMIT_SESSIONS', 5),
    ],

    // Desteklenen medya türleri
    'supported_media_types' => [
        'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'video' => ['mp4', 'avi', 'mov', 'wmv'],
        'audio' => ['mp3', 'wav', 'ogg', 'm4a'],
        'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'],
    ],

    // Özellikler
    'features' => [
        'auto_reply' => env('WHATSAPP_AUTO_REPLY', false),
        'message_encryption' => env('WHATSAPP_ENCRYPT_MESSAGES', false),
        'backup_sessions' => env('WHATSAPP_BACKUP_SESSIONS', true),
        'analytics' => env('WHATSAPP_ANALYTICS', true),
    ],
];
```

## 🔒 Güvenlik

### API Key Koruması
Laravel ve Node.js arasındaki tüm iletişim API key ile korunur:

```env
# Laravel .env
WHATSAPP_API_KEY=your-very-secure-api-key

# Node.js .env
API_KEY=your-very-secure-api-key
```

### Rate Limiting
API endpoint'leri rate limiting ile korunur:
- Dakikada maksimum mesaj sayısı
- Saatte maksimum oturum oluşturma

### Kullanıcı İzolasyonu
- Her kullanıcı sadece kendi oturumlarına erişebilir
- Middleware ile otomatik kontrol
- Veritabanı seviyesinde izolasyon

## 🧪 Test

```bash
# Testleri çalıştır
composer test

# Test coverage ile
composer test-coverage
```

## 📊 Production Deployment

### PM2 ile Node.js Servisi

```bash
cd whatsapp-bridge
npm run pm2:start

# Monitoring
pm2 status
pm2 logs whatsapp-bridge
pm2 restart whatsapp-bridge
```

### Nginx Yapılandırması

```nginx
# Laravel API
location /api/whatsapp {
    proxy_pass http://127.0.0.1:8000;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
}

# Node.js Bridge
location /whatsapp-bridge {
    proxy_pass http://127.0.0.1:3001;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header Connection "upgrade";
    proxy_set_header Upgrade $http_upgrade;
}
```

### Cron Jobs

```bash
# Pasif oturumları temizle (günlük)
0 2 * * * cd /path/to/your/app && php artisan whatsapp:cleanup-sessions --force

# Sağlık kontrolü (saatlik)
0 * * * * cd /path/to/your/app && php artisan whatsapp:health-check
```

## 🐛 Sorun Giderme

### Yaygın Sorunlar

1. **"Bridge service is offline"**
   ```bash
   cd whatsapp-bridge
   npm start
   ```

2. **"QR code expired"**
   ```bash
   php artisan whatsapp:cleanup-sessions --force
   # Yeni oturum başlatın
   ```

3. **"Authentication failed"**
   - WhatsApp Web'de diğer oturumları kapatın
   - Telefonda WhatsApp'ı yeniden başlatın

### Debug Modunda Çalıştırma

```bash
# Laravel debug
APP_DEBUG=true php artisan serve

# Node.js debug
DEBUG=* npm start
```

### Logları İnceleme

```bash
# Laravel logları
tail -f storage/logs/laravel.log

# Node.js logları
tail -f whatsapp-bridge/logs/whatsapp.log

# PM2 logları
pm2 logs whatsapp-bridge
```

## 🤝 Katkıda Bulunma

1. Fork yapın
2. Feature branch oluşturun (`git checkout -b feature/amazing-feature`)
3. Commit yapın (`git commit -m 'Add some amazing feature'`)
4. Push yapın (`git push origin feature/amazing-feature`)
5. Pull Request açın

## 📄 Lisans

Bu paket MIT lisansı altındadır. Detaylar için [LICENSE](LICENSE) dosyasına bakın.

## ⚠️ Önemli Notlar

- WhatsApp resmi olarak bot kullanımına izin vermez
- Bu paket sadece eğitim ve test amaçlı kullanılmalıdır
- Production kullanımında kendi sorumluluğunuzdadır
- WhatsApp'ın ToS'unu ihlal etmemeye dikkat edin

## 🙏 Teşekkürler

- [WhatsApp Web.js](https://github.com/pedroslopez/whatsapp-web.js) - Harika WhatsApp Web API
- [Laravel](https://laravel.com) - En iyi PHP framework
- Tüm katkıda bulunanlara ❤️
