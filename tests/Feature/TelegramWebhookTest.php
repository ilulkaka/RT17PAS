<?php

namespace Tests\Feature;

use Illuminate\Console\Command;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class TelegramWebhookTest extends TestCase
{
    public function test_start_message_is_replied_to_through_telegram_api(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.webhook_secret' => 'test-secret',
        ]);

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $response = $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => 12345, 'type' => 'private'],
                'text' => '/start@rt17pas_bot',
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'test-secret',
        ]);

        $response->assertOk()->assertJson(['ok' => true]);
        Http::assertSent(function (Request $request): bool {
            return str_ends_with($request->url(), '/sendMessage')
                && $request['chat_id'] === 12345
                && str_contains($request['text'], 'Selamat Datang')
                && str_contains($request['text'], "No HP: 081234567890\nBlok: A00/00");
        });
    }

    public function test_webhook_rejects_an_invalid_secret(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.webhook_secret' => 'test-secret',
        ]);

        Http::fake();

        $response = $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => 12345, 'type' => 'private'],
                'text' => '/start',
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'wrong-secret',
        ]);

        $response->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_webhook_can_be_registered_with_telegram(): void
    {
        config([
            'app.url' => 'https://rt17pas.example.com',
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.webhook_secret' => 'test-secret',
        ]);

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
            'https://rt17pas.example.com/api/telegram/webhook' => Http::response(['ok' => true], 200),
        ]);

        $this->artisan('telegram:set-webhook')
            ->expectsOutput('Telegram webhook berhasil didaftarkan dan endpoint terverifikasi.')
            ->assertExitCode(Command::SUCCESS);

        Http::assertSent(function (Request $request): bool {
            return str_ends_with($request->url(), '/setWebhook')
                && $request['url'] === 'https://rt17pas.example.com/api/telegram/webhook'
                && $request['secret_token'] === 'test-secret';
        });
        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://rt17pas.example.com/api/telegram/webhook'
                && $request->hasHeader('X-Telegram-Bot-Api-Secret-Token', 'test-secret')
                && $request['update_id'] === 0;
        });
    }

    public function test_webhook_registration_reports_a_server_secret_mismatch(): void
    {
        config([
            'app.url' => 'https://rt17pas.example.com',
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.webhook_secret' => 'test-secret',
        ]);

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
            'https://rt17pas.example.com/api/telegram/webhook' => Http::response(
                ['error' => 'Webhook belum dikonfigurasi.'],
                500
            ),
        ]);

        $this->artisan('telegram:set-webhook')
            ->expectsOutput('Telegram menerima webhook, tetapi endpoint pada APP_URL menolak verifikasi.')
            ->expectsOutput('HTTP status: 500')
            ->assertExitCode(Command::FAILURE);
    }

    public function test_webhook_registration_requires_a_secret(): void
    {
        config([
            'app.url' => 'https://rt17pas.example.com',
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.webhook_secret' => null,
        ]);

        Http::fake();

        $this->artisan('telegram:set-webhook')
            ->expectsOutput('TELEGRAM_WEBHOOK_SECRET belum diatur di .env.')
            ->assertExitCode(Command::FAILURE);

        Http::assertNothingSent();
    }

    public function test_webhook_registration_rejects_a_non_https_url(): void
    {
        config([
            'app.url' => 'http://localhost',
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.webhook_secret' => 'test-secret',
        ]);

        Http::fake();

        $this->artisan('telegram:set-webhook')
            ->expectsOutput('APP_URL harus menggunakan HTTPS dengan host yang valid.')
            ->assertExitCode(Command::FAILURE);

        Http::assertNothingSent();
    }

    public function test_webhook_registration_rejects_a_localhost_url(): void
    {
        config([
            'app.url' => 'https://localhost',
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.webhook_secret' => 'test-secret',
        ]);

        Http::fake();

        $this->artisan('telegram:set-webhook')
            ->expectsOutput('APP_URL tidak boleh menggunakan localhost atau IP lokal; Telegram memerlukan alamat publik.')
            ->assertExitCode(Command::FAILURE);

        Http::assertNothingSent();
    }

    public function test_webhook_registration_reports_transport_errors_without_exposing_the_token(): void
    {
        config([
            'app.url' => 'https://rt17pas.example.com',
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.webhook_secret' => 'test-secret',
        ]);

        Http::fake(function () {
            throw new \GuzzleHttp\Exception\RequestException(
                'TLS certificate verification failed',
                new \GuzzleHttp\Psr7\Request(
                    'POST',
                    'https://api.telegram.org/bottest-token/setWebhook'
                )
            );
        });

        $this->artisan('telegram:set-webhook')
            ->expectsOutput('Tidak dapat terhubung ke Telegram API. Periksa koneksi dan sertifikat CA/TLS server.')
            ->assertExitCode(Command::FAILURE);
    }

    public function test_start_handles_telegram_transport_errors_without_exposing_the_token(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.webhook_secret' => 'test-secret',
        ]);

        Http::fake(function () {
            throw new \GuzzleHttp\Exception\RequestException(
                'TLS certificate verification failed',
                new \GuzzleHttp\Psr7\Request(
                    'POST',
                    'https://api.telegram.org/bottest-token/sendMessage'
                )
            );
        });

        Log::shouldReceive('info')
            ->once()
            ->with('Telegram update received.', [
                'update_id' => null,
                'has_message' => true,
            ]);
        Log::shouldReceive('error')
            ->once()
            ->with('Telegram sendMessage request failed.', [
                'exception' => \GuzzleHttp\Exception\RequestException::class,
            ]);

        $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => 12345, 'type' => 'private'],
                'text' => '/start',
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'test-secret',
        ])->assertOk()->assertJson(['ok' => true]);
    }
}
