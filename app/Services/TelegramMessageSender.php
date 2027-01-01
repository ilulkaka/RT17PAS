<?php

namespace App\Services;

use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramMessageSender
{
    public function send(string|int $chatId, string $message): bool
    {
        $token = config('services.telegram.bot_token');

        if (! $token) {
            Log::error('Telegram bot token is not configured.');

            return false;
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout(10)
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $message,
                ]);
        } catch (ConnectionException|TransferException $e) {
            Log::error('Telegram sendMessage request failed.', [
                'exception' => get_class($e),
            ]);

            return false;
        }

        if (! $response->successful() || ! $response->json('ok')) {
            Log::error('Telegram rejected sendMessage request.', [
                'status' => $response->status(),
                'description' => $response->json('description'),
            ]);

            return false;
        }

        return true;
    }
}
