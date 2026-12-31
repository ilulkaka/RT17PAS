<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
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
                && str_contains($request['text'], 'Selamat Datang');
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
}
