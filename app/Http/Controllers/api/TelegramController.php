<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\WargaModel;

class TelegramBotController extends Controller
{
    private function sendMessage($chatId, $message)
    {
        $token = config('services.telegram.bot_token');

        return Http::timeout(10)->post(
            "https://api.telegram.org/bot{$token}/sendMessage",
            [
                'chat_id' => $chatId,
                'text' => $message
            ]
        );
    }

    public function webhook(Request $request)
    {
        // Validasi secret webhook Telegram
        $secret = config('services.telegram.webhook_secret');

        if (!$secret || !hash_equals(
            $secret,
            (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '')
        )) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $message = $request->input('message');

        if (!$message) {
            return response()->json(['ok' => true]);
        }

        $chatId = data_get($message, 'chat.id');
        $text = trim(data_get($message, 'text', ''));

        // Hanya menerima pesan private
        if (data_get($message, 'chat.type') !== 'private') {
            return response()->json(['ok' => true]);
        }

        if (!$chatId || !$text) {
            return response()->json(['ok' => true]);
        }

        // =====================================
        // COMMAND /START
        // =====================================

        if ($text === '/start') {

            $reply = "👋 Selamat Datang!\n\n"
                . "Silakan masukkan Nomor HP dan Blok Rumah Anda.\n\n"
                . "📱 Contoh:\n"
                . "081234567890 A00/00\n\n"
                . "Pastikan nomor HP dan blok rumah sesuai dengan data warga.";

            $this->sendMessage($chatId, $reply);

            return response()->json(['ok' => true]);
        }

        // =====================================
        // VALIDASI FORMAT
        // =====================================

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

        // =====================================
        // CARI DATA WARGA
        // =====================================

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

            // =====================================
            // CEK CHAT ID SUDAH TERDAFTAR
            // =====================================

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

            // =====================================
            // CEK CHAT ID DIGUNAKAN WARGA LAIN
            // =====================================

            $existingChat = WargaModel::where('chat_id', $chatId)
                ->where('id', '<>', $warga->id_warga)
                ->exists();

            if ($existingChat) {

                $this->sendMessage(
                    $chatId,
                    "⚠️ Akun Telegram ini sudah terdaftar "
                    . "untuk data warga lain."
                );

                return response()->json(['ok' => true]);
            }

            // =====================================
            // UPDATE CHAT ID
            // =====================================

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

            // =====================================
            // REGISTRASI BERHASIL
            // =====================================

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
                'error' => $e->getMessage()
            ]);

            $this->sendMessage(
                $chatId,
                "❌ Terjadi kesalahan sistem. "
                . "Silakan coba kembali nanti."
            );

            return response()->json(['ok' => false], 500);
        }

        return response()->json(['ok' => true]);
    }
}