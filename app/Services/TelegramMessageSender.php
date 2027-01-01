<?php

namespace App\Services;

use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramMessageSender
{
    public function send(string|int $chatId, string $message, ?array $replyMarkup = null): bool
    {
        $token = config('services.telegram.bot_token');

        if (! $token) {
            Log::error('Telegram bot token is not configured.');

            return false;
        }

        try {
            $payload = [
                'chat_id' => $chatId,
                'text' => $message,
            ];

            if ($replyMarkup !== null) {
                $payload['reply_markup'] = $replyMarkup;
            }

            $response = Http::acceptJson()
                ->asJson()
                ->timeout(10)
                ->post("https://api.telegram.org/bot{$token}/sendMessage", $payload);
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

    public function answerCallback(string $callbackId, ?string $text = null): bool
    {
        $token = config('services.telegram.bot_token');

        if (! $token) {
            Log::error('Telegram bot token is not configured.');

            return false;
        }

        $payload = ['callback_query_id' => $callbackId];

        if ($text !== null) {
            $payload['text'] = $text;
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout(10)
                ->post("https://api.telegram.org/bot{$token}/answerCallbackQuery", $payload);
        } catch (ConnectionException|TransferException $e) {
            Log::error('Telegram answerCallbackQuery request failed.', [
                'exception' => get_class($e),
            ]);

            return false;
        }

        if (! $response->successful() || ! $response->json('ok')) {
            Log::error('Telegram rejected answerCallbackQuery request.', [
                'status' => $response->status(),
                'description' => $response->json('description'),
            ]);

            return false;
        }

        return true;
    }
}
