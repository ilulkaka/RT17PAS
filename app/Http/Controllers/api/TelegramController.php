<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\WargaModel;
use Illuminate\Http\Request;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramController extends Controller
{
    private function sendMessage(string|int $chatId, string $message): bool
    {
        $token = config('services.telegram.bot_token');

        if (!$token) {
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
        } catch (ConnectionException $e) {
            Log::error('Telegram sendMessage request failed.', [
                'exception' => get_class($e),
            ]);
            return false;
        }

        if (!$response->successful() || !$response->json('ok')) {
            Log::error('Telegram rejected sendMessage request.', [
                'status' => $response->status(),
                'description' => $response->json('description'),
            ]);
            return false;
        }

        return true;
    }

    public function webhook(Request $request)
    {
        $secret = config('services.telegram.webhook_secret');

        if (!$secret) {
            Log::critical('Telegram webhook secret is not configured.');
            return response()->json(['error' => 'Webhook belum dikonfigurasi.'], 500);
        }

        if (!hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token', ''))) {
            Log::warning('Telegram webhook request has an invalid secret token.');
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        Log::info('Telegram webhook update received.', [
            'update_id' => $request->input('update_id'),
            'has_message' => $request->has('message'),
        ]);

        $message = $request->input('message');

        if (!$message) {
            return response()->json(['ok' => true]);
        }

        $chatId = data_get($message, 'chat.id');
        $text = trim((string) data_get($message, 'text', ''));

        if (data_get($message, 'chat.type') !== 'private') {
            return response()->json(['ok' => true]);
        }

        if ($chatId === null || $text === '') {
            return response()->json(['ok' => true]);
        }

        if (preg_match('/^\/start(?:@[A-Za-z0-9_]+)?(?:\s|$)/i', $text)) {
            $reply = "👋 Selamat Datang!\n\n"
                . "Silakan masukkan Nomor HP dan Blok Rumah Anda.\n\n"
                . "📱 Contoh:\n"
                . "081234567890 A00/00\n\n"
                . "Pastikan nomor HP dan blok rumah sesuai dengan data warga.";

            $this->sendMessage($chatId, $reply);

            return response()->json(['ok' => true]);
        }

        $pattern = '/^(08[0-9]{8,11})\s+([A-Z][0-9]{2}\/[0-9]{2})$/i';

        if (!preg_match($pattern, $text, $matches)) {

            $this->sendMessage(
                $chatId,
                "❌ Format tidak sesuai.\n\n"
                . "Gunakan format:\n"
                . "081234567890 A00/00"
            );

            return response()->json(['ok' => true]);
        }

        $phone = $matches[1];
        $block = strtoupper($matches[2]);

        try {
            $warga = WargaModel::where('no_telp', $phone)
                ->where('blok', $block)
                ->first();

            if (!$warga) {

                $this->sendMessage(
                    $chatId,
                    "❌ Registrasi gagal.\n\n"
                    . "Nomor HP atau blok rumah tidak ditemukan "
                    . "dalam database warga.\n\n"
                    . "Silakan hubungi pengurus."
                );

                return response()->json(['ok' => true]);
            }

            if (!empty($warga->chat_id)) {

                if ((string) $warga->chat_id === (string) $chatId) {

                    $this->sendMessage(
                        $chatId,
                        "✅ Akun Telegram Anda sudah terdaftar.\n\n"
                        . "Nama: {$warga->nama}\n"
                        . "Blok: {$warga->blok}"
                    );

                } else {

                    $this->sendMessage(
                        $chatId,
                        "⚠️ Data warga sudah terhubung "
                        . "dengan akun Telegram lain.\n\n"
                        . "Silakan hubungi pengurus untuk perubahan akun."
                    );
                }

                return response()->json(['ok' => true]);
            }

            $existingChat = WargaModel::where('chat_id', $chatId)
                ->where('id_warga', '<>', $warga->id_warga)
                ->exists();

            if ($existingChat) {

                $this->sendMessage(
                    $chatId,
                    "⚠️ Akun Telegram ini sudah terdaftar "
                    . "untuk data warga lain."
                );

                return response()->json(['ok' => true]);
            }

            $updated = WargaModel::where('id_warga', $warga->id_warga)
                ->whereNull('chat_id')
                ->update([
                    'chat_id' => $chatId
                ]);

            if ($updated === 0) {

                $this->sendMessage(
                    $chatId,
                    "⚠️ Registrasi belum dapat diproses. "
                    . "Silakan hubungi pengurus."
                );

                return response()->json(['ok' => true]);
            }

            $reply = "✅ Registrasi Berhasil!\n\n"
                . "👤 Nama: {$warga->nama}\n"
                . "📱 Nomor HP: {$warga->no_telp}\n"
                . "🏠 Blok Rumah: {$warga->blok}\n\n"
                . "Akun Telegram Anda berhasil terhubung "
                . "dengan data warga.\n\n"
                . "Terima kasih.";

            $this->sendMessage($chatId, $reply);

        } catch (\Throwable $e) {
            Log::error('Telegram registration error', [
                'exception' => get_class($e),
            ]);

            $this->sendMessage(
                $chatId,
                "❌ Terjadi kesalahan sistem. Silakan coba kembali nanti."
            );

            return response()->json(['ok' => false], 500);
        }

        return response()->json(['ok' => true]);
    }
}