<?php

use MuratCanKuru\LaravelWhatsappPackage\Http\Controllers\WhatsappController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// WhatsApp API Routes
Route::prefix('whatsapp')->group(function () {
    
    // Webhook endpoint (Node.js servisinden gelen veriler için)
    Route::post('/webhook', [WhatsappController::class, 'webhook'])
        ->name('whatsapp.webhook');
    
    // Authenticated user routes
    Route::middleware(['auth:sanctum'])->group(function () {
        
        // Session management
        Route::get('/sessions', [WhatsappController::class, 'index'])
            ->name('whatsapp.sessions.index');
            
        Route::post('/sessions', [WhatsappController::class, 'createSession'])
            ->name('whatsapp.sessions.create');
            
        Route::get('/sessions/{session}/status', [WhatsappController::class, 'getSessionStatus'])
            ->name('whatsapp.sessions.status');
            
        Route::get('/sessions/{session}/qr', [WhatsappController::class, 'getQrCode'])
            ->name('whatsapp.sessions.qr');
            
        Route::delete('/sessions/{session}', [WhatsappController::class, 'destroySession'])
            ->name('whatsapp.sessions.destroy');
        
        // Message management
        Route::get('/sessions/{session}/messages', [WhatsappController::class, 'getMessages'])
            ->name('whatsapp.messages.index');
            
        Route::get('/sessions/{session}/chats/{contact}/messages', [WhatsappController::class, 'getChatMessages'])
            ->name('whatsapp.messages.chat');
            
        Route::post('/sessions/{session}/messages', [WhatsappController::class, 'sendMessage'])
            ->name('whatsapp.messages.send');
    });
});

// Additional utility routes
Route::prefix('whatsapp/admin')->middleware(['auth:sanctum', 'admin'])->group(function () {
    
    // Admin only routes
    Route::get('/sessions/all', function () {
        return response()->json([
            'sessions' => \App\Models\WhatsappSession::with(['user', 'messages'])
                ->latest()
                ->paginate(20)
        ]);
    })->name('whatsapp.admin.sessions');
    
    Route::get('/stats', function () {
        return response()->json([
            'total_sessions' => \App\Models\WhatsappSession::count(),
            'active_sessions' => \App\Models\WhatsappSession::active()->count(),
            'ready_sessions' => \App\Models\WhatsappSession::ready()->count(),
            'total_messages' => \App\Models\WhatsappMessage::count(),
            'messages_today' => \App\Models\WhatsappMessage::whereDate('created_at', today())->count(),
            'top_users' => \App\Models\User::withCount(['whatsappSessions', 'whatsappMessages'])
                ->orderBy('whatsapp_sessions_count', 'desc')
                ->limit(10)
                ->get()
        ]);
    })->name('whatsapp.admin.stats');
});
