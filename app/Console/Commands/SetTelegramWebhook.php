<?php

namespace App\Console\Commands;

use GuzzleHttp\Exception\TransferException;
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

        $url = rtrim((string) config('app.url'), '/').'/api/telegram/webhook';

        if (! $token) {
            $this->error('TELEGRAM_BOT_TOKEN belum diatur di .env.');

            return self::FAILURE;
        }

        if (! $secret) {
            $this->error('TELEGRAM_WEBHOOK_SECRET belum diatur di .env.');

            return self::FAILURE;
        }

        $host = trim(strtolower((string) parse_url($url, PHP_URL_HOST)), '[]');
        $ip = filter_var($host, FILTER_VALIDATE_IP);
        $isReservedIp = $ip !== false
            && ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);

        if (! str_starts_with($url, 'https://') || ! $host) {
            $this->error('APP_URL harus menggunakan HTTPS dengan host yang valid.');

            return self::FAILURE;
        }

        if ($host === 'localhost' || $isReservedIp) {
            $this->error('APP_URL tidak boleh menggunakan localhost atau IP lokal; Telegram memerlukan alamat publik.');

            return self::FAILURE;
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout(15)
                ->post("https://api.telegram.org/bot{$token}/setWebhook", [
                    'url' => $url,
                    'secret_token' => $secret,
                    'allowed_updates' => ['message', 'callback_query'],
                ]);
        } catch (ConnectionException|TransferException) {
            $this->error('Tidak dapat terhubung ke Telegram API. Periksa koneksi dan sertifikat CA/TLS server.');

            return self::FAILURE;
        }

        if (! $response->successful() || ! $response->json('ok')) {
            $this->error('Gagal mendaftarkan webhook.');
            $this->line('HTTP status: '.$response->status());
            $this->line('Telegram: '.($response->json('description') ?? 'Tidak ada keterangan.'));

            return self::FAILURE;
        }

        try {
            $verification = Http::acceptJson()
                ->asJson()
                ->withHeaders([
                    'X-Telegram-Bot-Api-Secret-Token' => $secret,
                ])
                ->timeout(15)
                ->post($url, [
                    'update_id' => 0,
                ]);
        } catch (ConnectionException|TransferException) {
            $this->error('Telegram menerima webhook, tetapi endpoint aplikasi tidak dapat dijangkau untuk verifikasi.');

            return self::FAILURE;
        }

        if (! $verification->successful() || ! $verification->json('ok')) {
            $this->error('Telegram menerima webhook, tetapi endpoint pada APP_URL menolak verifikasi.');
            $this->line('HTTP status: '.$verification->status());
            $this->line('Pastikan aplikasi yang melayani APP_URL memakai TELEGRAM_WEBHOOK_SECRET yang sama dan config cache-nya sudah dibersihkan.');

            return self::FAILURE;
        }

        $commands = Http::acceptJson()
            ->asJson()
            ->timeout(15)
            ->post("https://api.telegram.org/bot{$token}/setMyCommands", [
                'commands' => [
                    ['command' => 'menu', 'description' => 'Tampilkan menu iuran RT 17'],
                    ['command' => 'start', 'description' => 'Mulai atau registrasi akun'],
                ],
            ]);

        if (! $commands->successful() || ! $commands->json('ok')) {
            $this->error('Webhook berhasil, tetapi menu perintah Telegram gagal dikonfigurasi.');
            $this->line('Telegram: '.($commands->json('description') ?? 'Tidak ada keterangan.'));

            return self::FAILURE;
        }

        $menuButton = Http::acceptJson()
            ->asJson()
            ->timeout(15)
            ->post("https://api.telegram.org/bot{$token}/setChatMenuButton", [
                'menu_button' => ['type' => 'commands'],
            ]);

        if (! $menuButton->successful() || ! $menuButton->json('ok')) {
            $this->error('Daftar perintah berhasil, tetapi tombol menu Telegram gagal dikonfigurasi.');
            $this->line('Telegram: '.($menuButton->json('description') ?? 'Tidak ada keterangan.'));

            return self::FAILURE;
        }

        $this->info('Telegram webhook berhasil didaftarkan dan endpoint terverifikasi.');
        $this->line('Webhook URL: '.$url);

        return self::SUCCESS;
    }
}
