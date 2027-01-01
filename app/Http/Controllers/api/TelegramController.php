<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Services\TelegramUpdateProcessor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TelegramController extends Controller
{
    public function webhook(Request $request, TelegramUpdateProcessor $processor)
    {
        $secret = config('services.telegram.webhook_secret');

        if (! $secret) {
            Log::critical('Telegram webhook secret is not configured.');

            return response()->json(['error' => 'Webhook belum dikonfigurasi.'], 500);
        }

        if (! hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token', ''))) {
            Log::warning('Telegram webhook request has an invalid secret token.');

            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $processed = $processor->process($request->all());

        return response()->json(
            ['ok' => $processed],
            $processed ? 200 : 500
        );
    }
}
