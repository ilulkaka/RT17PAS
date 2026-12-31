<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class SetTelegramWebhook extends Command
{
    protected $signature = 'telegram:set-webhook';

    protected $description = 'Register Telegram Bot Webhook';

    public function handle()
    {
        $token = config('services.telegram.bot_token');
        $secret = config('services.telegram.webhook_secret');

        $url = rtrim((string) config('app.url'), '/') . '/api/telegram/webhook';

        if (!$token || !$secret) {
            $this->error('Telegram token atau webhook secret belum diatur.');
            return self::FAILURE;
        }

        if (!str_starts_with($url, 'https://')) {
            $this->error('URL webhook Telegram harus menggunakan HTTPS. Periksa APP_URL.');
            return self::FAILURE;
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout(15)
                ->post("https://api.telegram.org/bot{$token}/setWebhook", [
                    'url' => $url,
                    'secret_token' => $secret,
                    'allowed_updates' => ['message'],
                ]);
        } catch (ConnectionException) {
            $this->error('Tidak dapat terhubung ke Telegram API. Periksa koneksi server.');
            return self::FAILURE;
        }

        if ($response->successful() && $response->json('ok')) {
            $this->info('Telegram webhook berhasil didaftarkan.');
            $this->line('Webhook URL: ' . $url);
            return self::SUCCESS;
        }

        $this->error('Gagal mendaftarkan webhook.');
        $this->line('HTTP status: ' . $response->status());
        $this->line('Telegram: ' . ($response->json('description') ?? 'Tidak ada keterangan.'));

        return self::FAILURE;
    }
}
