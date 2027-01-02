<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery;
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

        $query = Mockery::mock(Builder::class);
        $query->shouldReceive('where')->with('chat_id', 12345)->once()->andReturnSelf();
        $query->shouldReceive('first')->once()->andReturn(null);
        DB::shouldReceive('table')->with('tb_warga')->once()->andReturn($query);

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
                && str_contains($request['text'], '08100000000 - A00/00');
        });
    }

    public function test_start_shows_the_inline_menu_for_a_registered_resident(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.webhook_secret' => 'test-secret',
        ]);

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $query = Mockery::mock(Builder::class);
        $query->shouldReceive('where')->with('chat_id', 12345)->once()->andReturnSelf();
        $query->shouldReceive('first')->once()->andReturn((object) [
            'chat_id' => 12345,
            'blok' => 'A00/00',
        ]);
        DB::shouldReceive('table')->with('tb_warga')->once()->andReturn($query);

        $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => 12345, 'type' => 'private'],
                'text' => '/start',
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'test-secret',
        ])->assertOk();

        Http::assertSent(function (Request $request): bool {
            return str_ends_with($request->url(), '/sendMessage')
                && $request['chat_id'] === 12345
                && $request['reply_markup']['inline_keyboard'][0][0]['callback_data'] === 'cek_tagihan'
                && $request['reply_markup']['inline_keyboard'][1][0]['callback_data'] === 'riwayat'
                && $request['reply_markup']['inline_keyboard'][2][0]['callback_data'] === 'status_iuran'
                && $request['reply_markup']['inline_keyboard'][3][0]['callback_data'] === 'hubungi_pengurus';
        });
    }

    public function test_registered_resident_text_shows_the_inline_menu_without_start(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.webhook_secret' => 'test-secret',
        ]);

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $query = Mockery::mock(Builder::class);
        $query->shouldReceive('where')->with('chat_id', 12345)->once()->andReturnSelf();
        $query->shouldReceive('first')->once()->andReturn((object) [
            'chat_id' => 12345,
            'blok' => 'A00/00',
        ]);
        DB::shouldReceive('table')->with('tb_warga')->once()->andReturn($query);

        $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => 12345, 'type' => 'private'],
                'text' => 'menu',
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'test-secret',
        ])->assertOk();

        Http::assertSent(function (Request $request): bool {
            return str_ends_with($request->url(), '/sendMessage')
                && $request['chat_id'] === 12345
                && $request['reply_markup']['inline_keyboard'][0][0]['callback_data'] === 'cek_tagihan';
        });
    }

    public function test_cek_tagihan_callback_reports_unpaid_period_and_amount(): void
    {
        Carbon::setTestNow('2027-03-15 12:00:00');
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.webhook_secret' => 'test-secret',
            'services.telegram.monthly_fee' => 15000,
        ]);

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $residentQuery = Mockery::mock(Builder::class);
        $residentQuery->shouldReceive('where')->with('chat_id', 12345)->once()->andReturnSelf();
        $residentQuery->shouldReceive('first')->once()->andReturn((object) [
            'chat_id' => 12345,
            'blok' => 'A00/00',
        ]);

        $paymentQuery = Mockery::mock(Builder::class);
        $paymentQuery->shouldReceive('where')->with('blok', 'A00/00')->once()->andReturnSelf();
        $paymentQuery->shouldReceive('whereBetween')
            ->with('periode', ['2026-01-01', '2027-12-31'])
            ->once()
            ->andReturnSelf();
        $paymentQuery->shouldReceive('orderBy')->with('periode')->once()->andReturnSelf();
        $paymentQuery->shouldReceive('get')
            ->with(['periode', 'tgl_bayar', 'nominal'])
            ->once()
            ->andReturn(collect(array_merge(
                array_map(
                    static fn (int $month) => (object) [
                        'periode' => sprintf('2026-%02d-01', $month),
                    ],
                    range(1, 12)
                ),
                [(object) ['periode' => '2027-01-01']]
            )));

        DB::shouldReceive('table')->with('tb_warga')->once()->andReturn($residentQuery);
        DB::shouldReceive('table')->with('tb_iuran')->once()->andReturn($paymentQuery);

        $this->postJson('/api/telegram/webhook', [
            'callback_query' => [
                'id' => 'callback-1',
                'data' => 'cek_tagihan',
                'message' => [
                    'chat' => ['id' => 12345, 'type' => 'private'],
                ],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'test-secret',
        ])->assertOk()->assertJson(['ok' => true]);

        Http::assertSent(function (Request $request): bool {
            return str_ends_with($request->url(), '/answerCallbackQuery')
                && $request['callback_query_id'] === 'callback-1';
        });
        Http::assertSent(function (Request $request): bool {
            return str_ends_with($request->url(), '/sendMessage')
                && str_contains($request['text'], '02/2027, 03/2027')
                && str_contains($request['text'], 'Total tagihan: Rp 30.000');
        });

        Carbon::setTestNow();
    }

    public function test_hubungi_pengurus_callback_lists_active_phone_numbers(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.webhook_secret' => 'test-secret',
        ]);

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $residentQuery = Mockery::mock(Builder::class);
        $residentQuery->shouldReceive('where')->with('chat_id', 12345)->once()->andReturnSelf();
        $residentQuery->shouldReceive('first')->once()->andReturn((object) [
            'chat_id' => 12345,
            'blok' => 'A00/00',
        ]);

        $pengurusQuery = Mockery::mock(Builder::class);
        $pengurusQuery->shouldReceive('where')->with('status', 'Aktif')->once()->andReturnSelf();
        $pengurusQuery->shouldReceive('whereNotNull')->with('no_telp')->once()->andReturnSelf();
        $pengurusQuery->shouldReceive('pluck')->with('no_telp')->once()->andReturn(collect(['08123456789']));

        DB::shouldReceive('table')->with('tb_warga')->once()->andReturn($residentQuery);
        DB::shouldReceive('table')->with('tb_pengurus')->once()->andReturn($pengurusQuery);

        $this->postJson('/api/telegram/webhook', [
            'callback_query' => [
                'id' => 'callback-contact',
                'data' => 'hubungi_pengurus',
                'message' => [
                    'chat' => ['id' => 12345, 'type' => 'private'],
                ],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'test-secret',
        ])->assertOk()->assertJson(['ok' => true]);

        Http::assertSent(function (Request $request): bool {
            return str_ends_with($request->url(), '/sendMessage')
                && str_contains($request['text'], '08123456789');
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
                && $request['secret_token'] === 'test-secret'
                && $request['allowed_updates'] === ['message', 'callback_query'];
        });
        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://rt17pas.example.com/api/telegram/webhook'
                && $request->hasHeader('X-Telegram-Bot-Api-Secret-Token', 'test-secret')
                && $request['update_id'] === 0;
        });
        Http::assertSent(function (Request $request): bool {
            return str_ends_with($request->url(), '/setMyCommands')
                && $request['commands'][0] === [
                    'command' => 'menu',
                    'description' => 'Tampilkan menu iuran RT 17',
                ];
        });
        Http::assertSent(function (Request $request): bool {
            return str_ends_with($request->url(), '/setChatMenuButton')
                && $request['menu_button'] === ['type' => 'commands'];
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
                'has_callback_query' => false,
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
