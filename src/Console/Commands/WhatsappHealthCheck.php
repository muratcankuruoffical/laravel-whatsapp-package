<?php

namespace MuratCanKuru\LaravelWhatsappPackage\Console\Commands;

use MuratCanKuru\LaravelWhatsappPackage\Models\WhatsappSession;
use MuratCanKuru\LaravelWhatsappPackage\Services\WhatsappService;
use Illuminate\Console\Command;

class WhatsappHealthCheck extends Command
{
    protected $signature = 'whatsapp:health-check
                            {--detailed : Show detailed information}';

    protected $description = 'Check WhatsApp service health and status';

    protected WhatsappService $whatsappService;

    public function __construct(WhatsappService $whatsappService)
    {
        parent::__construct();
        $this->whatsappService = $whatsappService;
    }

    public function handle()
    {
        $this->info('🔍 WhatsApp Service Health Check');
        $this->line('');

        // Check Node.js bridge service
        $this->checkBridgeService();
        
        // Check database
        $this->checkDatabase();
        
        // Check sessions
        $this->checkSessions();
        
        // Detailed info if requested
        if ($this->option('detailed')) {
            $this->showDetailedInfo();
        }

        return 0;
    }

    private function checkBridgeService(): void
    {
        $this->info('📡 Checking Node.js Bridge Service...');
        
        try {
            $health = $this->whatsappService->checkServiceHealth();
            
            if ($health['success']) {
                $this->line("   ✅ Bridge service is <fg=green>online</>");
                $this->line("   ⏱️  Response time: {$health['response_time']}ms");
            } else {
                $this->line("   ❌ Bridge service is <fg=red>offline</>");
                $this->line("   🔗 URL: " . config('whatsapp.node_service_url'));
                $this->warn("   ⚠️  Error: " . ($health['error'] ?? 'Unknown'));
            }
        } catch (\Exception $e) {
            $this->error("   ❌ Bridge service check failed: {$e->getMessage()}");
        }
        
        $this->line('');
    }

    private function checkDatabase(): void
    {
        $this->info('🗄️  Checking Database...');
        
        try {
            $sessionCount = WhatsappSession::count();
            $this->line("   ✅ Database connection: <fg=green>OK</>");
            $this->line("   📊 Total sessions: {$sessionCount}");
        } catch (\Exception $e) {
            $this->error("   ❌ Database check failed: {$e->getMessage()}");
        }
        
        $this->line('');
    }

    private function checkSessions(): void
    {
        $this->info('📱 Checking Active Sessions...');
        
        try {
            $activeSessions = WhatsappSession::active()->count();
            $readySessions = WhatsappSession::ready()->count();
            $pendingSessions = WhatsappSession::where('status', 'pending')->count();
            
            $this->line("   📊 Active sessions: {$activeSessions}");
            $this->line("   ✅ Ready sessions: <fg=green>{$readySessions}</>");
            $this->line("   ⏳ Pending sessions: <fg=yellow>{$pendingSessions}</>");
            
            if ($readySessions > 0) {
                $this->line("   🎉 WhatsApp integration is <fg=green>working</>");
            } else {
                $this->line("   ⚠️  No ready sessions found");
            }
        } catch (\Exception $e) {
            $this->error("   ❌ Session check failed: {$e->getMessage()}");
        }
        
        $this->line('');
    }

    private function showDetailedInfo(): void
    {
        $this->info('📋 Detailed Information');
        $this->line('');

        // Configuration
        $this->line('<fg=blue>Configuration:</fg=blue>');
        $this->line("   Node Service URL: " . config('whatsapp.node_service_url'));
        $this->line("   Max Sessions/User: " . config('whatsapp.max_sessions_per_user'));
        $this->line("   Session Timeout: " . config('whatsapp.session_timeout') . ' minutes');
        $this->line("   Auto Cleanup: " . (config('whatsapp.auto_cleanup_sessions') ? 'Enabled' : 'Disabled'));
        $this->line('');

        // Recent sessions
        $recentSessions = WhatsappSession::with('user')
            ->latest()
            ->limit(5)
            ->get();

        if ($recentSessions->isNotEmpty()) {
            $this->line('<fg=blue>Recent Sessions:</fg=blue>');
            
            $headers = ['ID', 'User', 'Status', 'Phone', 'Last Seen'];
            $rows = $recentSessions->map(function ($session) {
                return [
                    $session->id,
                    $session->user->name ?? 'Unknown',
                    $session->status,
                    $session->phone_number ?? 'N/A',
                    $session->last_seen?->diffForHumans() ?? 'Never'
                ];
            });

            $this->table($headers, $rows);
        }

        // System info
        $this->line('<fg=blue>System Information:</fg=blue>');
        $this->line("   PHP Version: " . PHP_VERSION);
        $this->line("   Laravel Version: " . app()->version());
        $this->line("   Package Version: 1.0.0"); // You can make this dynamic
        
        // Disk space for sessions
        $sessionPath = base_path('.wwebjs_auth');
        if (is_dir($sessionPath)) {
            $size = $this->getDirectorySize($sessionPath);
            $this->line("   Session Storage: " . $this->formatBytes($size));
        }
    }

    private function getDirectorySize(string $directory): int
    {
        $size = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory)) as $file) {
            $size += $file->getSize();
        }
        return $size;
    }

    private function formatBytes(int $size, int $precision = 2): string
    {
        $base = log($size, 1024);
        $suffixes = ['B', 'KB', 'MB', 'GB', 'TB'];
        return round(pow(1024, $base - floor($base)), $precision) . ' ' . $suffixes[floor($base)];
    }
}
