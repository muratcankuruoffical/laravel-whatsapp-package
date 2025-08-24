<?php

namespace MuratCanKuru\LaravelWhatsappPackage\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class InstallWhatsappBridge extends Command
{
    protected $signature = 'whatsapp:install-bridge
                            {--force : Overwrite existing files}';

    protected $description = 'Install and setup WhatsApp Node.js bridge service';

    public function handle()
    {
        $this->info('🚀 Installing WhatsApp Bridge Service...');

        $bridgePath = base_path('whatsapp-bridge');
        $stubsPath = __DIR__ . '/../../../stubs/node-bridge';

        // Check if bridge already exists
        if (File::exists($bridgePath) && !$this->option('force')) {
            if (!$this->confirm('WhatsApp bridge already exists. Overwrite?')) {
                $this->info('❌ Installation cancelled.');
                return 0;
            }
        }

        try {
            // Copy bridge files
            if (File::exists($bridgePath)) {
                File::deleteDirectory($bridgePath);
            }

            File::copyDirectory($stubsPath, $bridgePath);
            $this->info('✅ Bridge files copied to: ' . $bridgePath);

            // Create .env file from example
            $envPath = $bridgePath . '/.env';
            $envExamplePath = $bridgePath . '/env.example';

            if (!File::exists($envPath) && File::exists($envExamplePath)) {
                File::copy($envExamplePath, $envPath);
                $this->info('✅ Created .env file from example');
            }

            // Update .env with Laravel URL
            $this->updateBridgeEnv($envPath);

            $this->info("\n🎉 WhatsApp Bridge installed successfully!");
            $this->info("\n📋 Next steps:");
            $this->line("1. cd whatsapp-bridge");
            $this->line("2. npm install");
            $this->line("3. Edit .env file with your settings");
            $this->line("4. npm start (or npm run pm2:start for production)");
            
            $this->warn("\n⚠️  Don't forget to update the API_KEY in both Laravel and Node.js .env files!");

        } catch (\Exception $e) {
            $this->error('❌ Installation failed: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }

    private function updateBridgeEnv(string $envPath): void
    {
        if (!File::exists($envPath)) {
            return;
        }

        $envContent = File::get($envPath);
        $appUrl = config('app.url', 'http://localhost:8000');

        // Update Laravel webhook URL
        $envContent = str_replace(
            'LARAVEL_WEBHOOK_URL=http://localhost:8000/api/whatsapp/webhook',
            "LARAVEL_WEBHOOK_URL={$appUrl}/api/whatsapp/webhook",
            $envContent
        );

        // Generate a random API key if it's the default one
        if (str_contains($envContent, 'your-secret-api-key-change-this')) {
            $apiKey = 'whatsapp_' . bin2hex(random_bytes(16));
            $envContent = str_replace(
                'your-secret-api-key-change-this',
                $apiKey,
                $envContent
            );

            $this->info("✅ Generated API key: {$apiKey}");
            $this->warn("📝 Add this to your Laravel .env: WHATSAPP_API_KEY={$apiKey}");
        }

        File::put($envPath, $envContent);
    }
}
