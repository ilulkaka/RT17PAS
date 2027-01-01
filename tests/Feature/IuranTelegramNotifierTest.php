<?php

namespace Tests\Feature;

use App\Services\IuranTelegramNotifier;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IuranTelegramNotifierTest extends TestCase
{
    public function test_it_sends_payment_details_once_to_each_registered_chat_id(): void
    {
        config(['services.telegram.bot_token' => 'test-token']);

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $sentCount = app(IuranTelegramNotifier::class)->notify(
            ['12345', '12345', null, ''],
            '2027-05-10',
            ['2027-01', '2027-02'],
            'A00/00',
            250000
        );

        $this->assertSame(1, $sentCount);
        Http::assertSent(function (Request $request): bool {
            return str_ends_with($request->url(), '/sendMessage')
                && $request['chat_id'] === '12345'
                && str_contains($request['text'], 'Tanggal pembayaran: 10/05/2027')
                && str_contains($request['text'], 'Periode: 01/2027, 02/2027')
                && str_contains($request['text'], 'Blok: A00/00')
                && str_contains($request['text'], 'Total nominal: Rp 250.000');
        });
        Http::assertSentCount(1);
    }

    public function test_it_does_not_send_when_no_chat_id_is_registered(): void
    {
        config(['services.telegram.bot_token' => 'test-token']);

        Http::fake();

        $sentCount = app(IuranTelegramNotifier::class)->notify(
            [],
            '2027-05-10',
            ['2027-05'],
            'A00/00',
            100000
        );

        $this->assertSame(0, $sentCount);
        Http::assertNothingSent();
    }
}
