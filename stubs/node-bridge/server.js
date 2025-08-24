const express = require('express');
const cors = require('cors');
const helmet = require('helmet');
const rateLimit = require('express-rate-limit');
const { Client, LocalAuth, MessageMedia } = require('whatsapp-web.js');
const axios = require('axios');
const QRCode = require('qrcode');
require('dotenv').config();

const app = express();
const PORT = process.env.PORT || 3001;
const LARAVEL_WEBHOOK_URL = process.env.LARAVEL_WEBHOOK_URL || 'http://localhost:8000/api/whatsapp/webhook';
const API_KEY = process.env.API_KEY || 'your-secret-api-key';

// Middleware
app.use(helmet());
app.use(cors());
app.use(express.json({ limit: '50mb' }));
app.use(express.urlencoded({ extended: true, limit: '50mb' }));

// Rate limiting
const limiter = rateLimit({
    windowMs: 15 * 60 * 1000, // 15 minutes
    max: 100 // limit each IP to 100 requests per windowMs
});
app.use('/api', limiter);

// API Key middleware
const authenticateApiKey = (req, res, next) => {
    const apiKey = req.headers['x-api-key'];
    if (apiKey !== API_KEY) {
        return res.status(401).json({ error: 'Invalid API key' });
    }
    next();
};

app.use('/api', authenticateApiKey);

// WhatsApp clients storage
const clients = new Map();

// Laravel webhook fonksiyonu
async function sendToLaravel(event, sessionId, data = {}) {
    try {
        await axios.post(LARAVEL_WEBHOOK_URL, {
            event,
            session_id: sessionId,
            ...data
        }, {
            headers: {
                'X-API-Key': API_KEY,
                'Content-Type': 'application/json'
            },
            timeout: 10000
        });
    } catch (error) {
        console.error(`Laravel webhook error for ${event}:`, error.message);
    }
}

// WhatsApp client oluştur
function createWhatsAppClient(sessionId) {
    const client = new Client({
        authStrategy: new LocalAuth({
            clientId: sessionId
        }),
        puppeteer: {
            headless: true,
            args: [
                '--no-sandbox',
                '--disable-setuid-sandbox',
                '--disable-dev-shm-usage',
                '--disable-accelerated-2d-canvas',
                '--no-first-run',
                '--no-zygote',
                '--single-process',
                '--disable-gpu'
            ]
        }
    });

    // QR Code event
    client.on('qr', async (qr) => {
        console.log(`QR Code generated for session: ${sessionId}`);
        
        try {
            // QR code'u base64 formatına çevir
            const qrCodeBase64 = await QRCode.toDataURL(qr);
            
            await sendToLaravel('qr', sessionId, {
                qr: qrCodeBase64,
                raw_qr: qr
            });
        } catch (error) {
            console.error('QR code generation error:', error);
        }
    });

    // Authentication event
    client.on('authenticated', async () => {
        console.log(`Client authenticated: ${sessionId}`);
        await sendToLaravel('authenticated', sessionId);
    });

    // Ready event
    client.on('ready', async () => {
        console.log(`Client ready: ${sessionId}`);
        
        try {
            const clientInfo = client.info;
            await sendToLaravel('ready', sessionId, {
                client_info: {
                    phone: clientInfo.wid.user,
                    name: clientInfo.pushname,
                    platform: clientInfo.platform
                }
            });
        } catch (error) {
            console.error('Ready event error:', error);
        }
    });

    // Message event
    client.on('message', async (msg) => {
        console.log(`Message received in session ${sessionId}: ${msg.body}`);
        
        try {
            const contact = await msg.getContact();
            const chat = await msg.getChat();
            
            const messageData = {
                message: {
                    id: msg.id.id,
                    from: msg.from,
                    to: msg.to,
                    body: msg.body,
                    type: msg.type,
                    timestamp: msg.timestamp,
                    is_group: chat.isGroup,
                    group_name: chat.isGroup ? chat.name : null,
                    contact_name: contact.name || contact.pushname,
                    has_media: msg.hasMedia,
                    is_forwarded: msg.isForwarded,
                    mentioned_ids: msg.mentionedIds || []
                }
            };

            // Medya varsa indir
            if (msg.hasMedia) {
                try {
                    const media = await msg.downloadMedia();
                    messageData.message.media_data = {
                        mimetype: media.mimetype,
                        filename: media.filename,
                        size: media.data.length,
                        data: media.data // Base64 encoded
                    };
                } catch (mediaError) {
                    console.error('Media download error:', mediaError);
                }
            }

            await sendToLaravel('message', sessionId, messageData);
        } catch (error) {
            console.error('Message event error:', error);
        }
    });

    // Disconnected event
    client.on('disconnected', async (reason) => {
        console.log(`Client disconnected: ${sessionId}, reason: ${reason}`);
        await sendToLaravel('disconnected', sessionId, { reason });
        clients.delete(sessionId);
    });

    // Auth failure event
    client.on('auth_failure', async (msg) => {
        console.log(`Auth failure for session ${sessionId}:`, msg);
        await sendToLaravel('auth_failure', sessionId, { error: msg });
    });

    // Error event
    client.on('error', async (error) => {
        console.error(`Client error for session ${sessionId}:`, error);
        await sendToLaravel('error', sessionId, { error: error.message });
    });

    return client;
}

// API Routes

// Health check
app.get('/health', (req, res) => {
    res.json({ 
        status: 'ok', 
        timestamp: new Date().toISOString(),
        active_sessions: clients.size
    });
});

// Initialize session
app.post('/api/sessions/initialize', async (req, res) => {
    const { session_id } = req.body;
    
    if (!session_id) {
        return res.status(400).json({ error: 'session_id is required' });
    }

    if (clients.has(session_id)) {
        return res.status(409).json({ error: 'Session already exists' });
    }

    try {
        const client = createWhatsAppClient(session_id);
        clients.set(session_id, client);
        
        await client.initialize();
        
        res.json({ 
            success: true, 
            message: 'Session initialized',
            session_id 
        });
    } catch (error) {
        console.error('Session initialization error:', error);
        clients.delete(session_id);
        res.status(500).json({ error: error.message });
    }
});

// Get session status
app.get('/api/sessions/:sessionId/status', (req, res) => {
    const { sessionId } = req.params;
    const client = clients.get(sessionId);
    
    if (!client) {
        return res.status(404).json({ error: 'Session not found' });
    }

    res.json({
        session_id: sessionId,
        state: client.pupPage ? 'active' : 'inactive',
        info: client.info || null
    });
});

// Send message
app.post('/api/messages/send', async (req, res) => {
    const { session_id, to, message, type = 'text', media_url } = req.body;
    
    if (!session_id || !to || !message) {
        return res.status(400).json({ error: 'session_id, to, and message are required' });
    }

    const client = clients.get(session_id);
    if (!client) {
        return res.status(404).json({ error: 'Session not found' });
    }

    try {
        let sentMessage;
        
        if (type === 'media' && media_url) {
            const media = await MessageMedia.fromUrl(media_url);
            sentMessage = await client.sendMessage(to, media, { caption: message });
        } else {
            sentMessage = await client.sendMessage(to, message);
        }
        
        res.json({
            success: true,
            message_id: sentMessage.id.id,
            timestamp: sentMessage.timestamp
        });
    } catch (error) {
        console.error('Send message error:', error);
        res.status(500).json({ error: error.message });
    }
});

// Get contacts
app.get('/api/sessions/:sessionId/contacts', async (req, res) => {
    const { sessionId } = req.params;
    const client = clients.get(sessionId);
    
    if (!client) {
        return res.status(404).json({ error: 'Session not found' });
    }

    try {
        const contacts = await client.getContacts();
        const formattedContacts = contacts.map(contact => ({
            id: contact.id.user,
            name: contact.name || contact.pushname,
            number: contact.number,
            is_business: contact.isBusiness,
            is_my_contact: contact.isMyContact
        }));
        
        res.json({ contacts: formattedContacts });
    } catch (error) {
        console.error('Get contacts error:', error);
        res.status(500).json({ error: error.message });
    }
});

// Get chats
app.get('/api/sessions/:sessionId/chats', async (req, res) => {
    const { sessionId } = req.params;
    const client = clients.get(sessionId);
    
    if (!client) {
        return res.status(404).json({ error: 'Session not found' });
    }

    try {
        const chats = await client.getChats();
        const formattedChats = chats.map(chat => ({
            id: chat.id._serialized,
            name: chat.name,
            is_group: chat.isGroup,
            is_readonly: chat.isReadOnly,
            unread_count: chat.unreadCount,
            last_message: chat.lastMessage ? {
                body: chat.lastMessage.body,
                timestamp: chat.lastMessage.timestamp,
                from: chat.lastMessage.from
            } : null
        }));
        
        res.json({ chats: formattedChats });
    } catch (error) {
        console.error('Get chats error:', error);
        res.status(500).json({ error: error.message });
    }
});

// Download media
app.get('/api/messages/:messageId/media', async (req, res) => {
    const { messageId } = req.params;
    const { session_id } = req.query;
    
    if (!session_id) {
        return res.status(400).json({ error: 'session_id is required' });
    }

    const client = clients.get(session_id);
    if (!client) {
        return res.status(404).json({ error: 'Session not found' });
    }

    try {
        // Bu özellik için WhatsApp Web.js'te message ID ile media indirme
        // şu an için sınırlı, gerçek implementasyonda message objesini 
        // cache'lemek gerekebilir
        res.status(501).json({ error: 'Media download by message ID not implemented yet' });
    } catch (error) {
        console.error('Download media error:', error);
        res.status(500).json({ error: error.message });
    }
});

// Destroy session
app.delete('/api/sessions/:sessionId', async (req, res) => {
    const { sessionId } = req.params;
    const client = clients.get(sessionId);
    
    if (!client) {
        return res.status(404).json({ error: 'Session not found' });
    }

    try {
        await client.destroy();
        clients.delete(sessionId);
        
        res.json({ 
            success: true, 
            message: 'Session destroyed' 
        });
    } catch (error) {
        console.error('Destroy session error:', error);
        res.status(500).json({ error: error.message });
    }
});

// List active sessions
app.get('/api/sessions', (req, res) => {
    const sessions = Array.from(clients.keys()).map(sessionId => {
        const client = clients.get(sessionId);
        return {
            session_id: sessionId,
            state: client.pupPage ? 'active' : 'inactive',
            info: client.info || null
        };
    });
    
    res.json({ sessions });
});

// Error handler
app.use((error, req, res, next) => {
    console.error('Express error:', error);
    res.status(500).json({ error: 'Internal server error' });
});

// Graceful shutdown
process.on('SIGINT', async () => {
    console.log('\n🛑 Shutting down gracefully...');
    
    for (const [sessionId, client] of clients) {
        try {
            console.log(`Destroying session: ${sessionId}`);
            await client.destroy();
        } catch (error) {
            console.error(`Error destroying session ${sessionId}:`, error);
        }
    }
    
    process.exit(0);
});

process.on('unhandledRejection', (reason, promise) => {
    console.error('Unhandled Rejection at:', promise, 'reason:', reason);
});

app.listen(PORT, () => {
    console.log(`🚀 WhatsApp Bridge Server running on port ${PORT}`);
    console.log(`📋 Environment: ${process.env.NODE_ENV || 'development'}`);
    console.log(`🔗 Laravel webhook: ${LARAVEL_WEBHOOK_URL}`);
});
