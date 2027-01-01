<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class IuranTelegramNotifier
{
    public function __construct(private TelegramMessageSender $messageSender) {}

    public function notify(
        iterable $chatIds,
        string $paymentDate,
        array $periods,
        string $block,
        float $totalAmount
    ): int {
        $chatIds = collect($chatIds)
            ->map(static fn ($chatId) => trim((string) $chatId))
            ->filter()
            ->unique()
            ->values();

        if ($chatIds->isEmpty()) {
            Log::info('Telegram iuran notification skipped; no registered chat ID.', [
                'block' => $block,
            ]);

            return 0;
        }

        $periodLabels = array_map(
            static fn (string $period) => Carbon::createFromFormat('Y-m', $period)->format('m/Y'),
            $periods
        );

        $message = "✅ Pembayaran iuran berhasil dicatat.\n\n"
            .'Tanggal pembayaran: '.Carbon::parse($paymentDate)->format('d/m/Y')."\n"
            .'Periode: '.implode(', ', $periodLabels)."\n"
            ."Blok: {$block}\n"
            .'Total nominal: Rp '.number_format($totalAmount, 0, ',', '.');

        $sentCount = 0;

        foreach ($chatIds as $chatId) {
            if ($this->messageSender->send($chatId, $message)) {
                $sentCount++;
            }
        }

        return $sentCount;
    }
}
