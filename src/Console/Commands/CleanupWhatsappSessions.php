<?php

namespace MuratCanKuru\LaravelWhatsappPackage\Console\Commands;

use MuratCanKuru\LaravelWhatsappPackage\Models\WhatsappSession;
use MuratCanKuru\LaravelWhatsappPackage\Services\WhatsappService;
use Illuminate\Console\Command;

class CleanupWhatsappSessions extends Command
{
    protected $signature = 'whatsapp:cleanup-sessions
                            {--force : Force cleanup without confirmation}
                            {--days=7 : Days of inactivity before cleanup}';

    protected $description = 'Clean up inactive WhatsApp sessions';

    protected WhatsappService $whatsappService;

    public function __construct(WhatsappService $whatsappService)
    {
        parent::__construct();
        $this->whatsappService = $whatsappService;
    }

    public function handle()
    {
        $days = $this->option('days');
        $force = $this->option('force');

        $this->info("🔍 Searching for inactive sessions older than {$days} days...");

        $inactiveSessions = WhatsappSession::where('last_seen', '<', now()->subDays($days))
            ->whereIn('status', ['disconnected', 'failed'])
            ->get();

        if ($inactiveSessions->isEmpty()) {
            $this->info('✅ No inactive sessions found to cleanup.');
            return 0;
        }

        $this->info("Found {$inactiveSessions->count()} inactive sessions:");

        $headers = ['ID', 'User', 'Session ID', 'Status', 'Last Seen'];
        $rows = $inactiveSessions->map(function ($session) {
            return [
                $session->id,
                $session->user->name ?? 'Unknown',
                $session->session_id,
                $session->status,
                $session->last_seen?->diffForHumans() ?? 'Never'
            ];
        });

        $this->table($headers, $rows);

        if (!$force && !$this->confirm('Do you want to cleanup these sessions?')) {
            $this->info('❌ Cleanup cancelled.');
            return 0;
        }

        $cleanedCount = 0;
        $errorCount = 0;

        foreach ($inactiveSessions as $session) {
            try {
                // Node.js servisinden oturumu temizle
                $this->whatsappService->destroySession($session->session_id);
                
                // Veritabanından sil
                $session->delete();
                
                $cleanedCount++;
                $this->line("✅ Cleaned session: {$session->session_id}");
                
            } catch (\Exception $e) {
                $errorCount++;
                $this->error("❌ Error cleaning session {$session->session_id}: {$e->getMessage()}");
            }
        }

        $this->info("\n🎉 Cleanup completed!");
        $this->info("✅ Successfully cleaned: {$cleanedCount} sessions");
        
        if ($errorCount > 0) {
            $this->warn("⚠️  Errors encountered: {$errorCount} sessions");
        }

        return 0;
    }
}
