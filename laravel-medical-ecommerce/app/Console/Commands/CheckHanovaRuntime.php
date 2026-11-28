<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckHanovaRuntime extends Command
{
    protected $signature = 'hanova:runtime-check';

    protected $description = 'Report deployment settings that affect realtime chat and persistent uploads';

    public function handle(): int
    {
        $missingPusher = collect([
            'PUSHER_APP_ID' => config('broadcasting.connections.pusher.app_id'),
            'PUSHER_APP_KEY' => config('broadcasting.connections.pusher.key'),
            'PUSHER_APP_SECRET' => config('broadcasting.connections.pusher.secret'),
            'PUSHER_APP_CLUSTER' => config('broadcasting.connections.pusher.options.cluster'),
        ])->filter(fn ($value) => blank($value))->keys()->values();

        if (config('broadcasting.default') !== 'pusher' || $missingPusher->isNotEmpty()) {
            $this->reportWarning('Realtime chat is not fully configured.', [
                'broadcast_connection' => config('broadcasting.default'),
                'missing_variables' => $missingPusher->all(),
            ]);
        } else {
            $this->info('Realtime chat configuration is present.');
        }

        $publicPath = storage_path('app/public');
        if (! is_dir($publicPath) || ! is_writable($publicPath)) {
            $this->reportWarning('Public upload storage is not writable.', ['path' => $publicPath]);
        } elseif (app()->environment('production') && blank(env('RAILWAY_VOLUME_MOUNT_PATH'))) {
            $this->reportWarning(
                'Public uploads are writable but no Railway volume mount was detected; uploaded images may be lost after redeploy.',
                ['recommended_mount_path' => storage_path()],
            );
        } else {
            $this->info('Upload storage is writable and a persistent mount is available.');
        }

        return self::SUCCESS;
    }

    private function reportWarning(string $message, array $context): void
    {
        $this->warn($message.' '.json_encode($context, JSON_UNESCAPED_SLASHES));
        Log::warning($message, $context);
    }
}
