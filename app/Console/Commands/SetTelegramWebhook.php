<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SetTelegramWebhook extends Command
{
    protected $signature = 'telegram:set-webhook';

    protected $description = 'Register Telegram Bot Webhook';

    public function handle()
    {
        $token = config('services.telegram.bot_token');
        $secret = config('services.telegram.webhook_secret');

        $url = config('app.url') . '/api/telegram/webhook';

        if (!$token || !$secret) {
            $this->error('Telegram token atau webhook secret belum diatur.');
            return self::FAILURE;
        }

        $response = Http::post(
            "https://api.telegram.org/bot{$token}/setWebhook",
            [
                'url' => $url,
                'secret_token' => $secret,
                'allowed_updates' => ['message']
            ]
        );

        if ($response->successful() && $response->json('ok')) {
            $this->info('Telegram webhook berhasil didaftarkan.');
            $this->line('Webhook URL: ' . $url);
            return self::SUCCESS;
        }

        $this->error('Gagal mendaftarkan webhook.');
        $this->line($response->body());

        return self::FAILURE;
    }
}
