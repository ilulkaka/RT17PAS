<?php

namespace App\Services;

use App\Models\WargaModel;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramUpdateProcessor
{
    public function __construct(private TelegramRegistrationInput $registrationInput) {}

    private function sendMessage(string|int $chatId, string $message): bool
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

    public function process(array $update): bool
    {
        Log::info('Telegram update received.', [
            'update_id' => data_get($update, 'update_id'),
            'has_message' => data_get($update, 'message') !== null,
        ]);

        $message = data_get($update, 'message');

        if (! $message) {
            return true;
        }

        $chatId = data_get($message, 'chat.id');
        $text = trim((string) data_get($message, 'text', ''));

        if (data_get($message, 'chat.type') !== 'private' || $chatId === null || $text === '') {
            return true;
        }

        if (preg_match('/^\/start(?:@[A-Za-z0-9_]+)?(?:\s|$)/i', $text)) {
            $reply = "👋 Selamat Datang Warga RT 17 !\n\n"
                ."Silakan kirim Nomor HP dan Blok Rumah Anda dalam dua baris:\n\n"
                ."No HP: 081234567890\n"
                ."Blok: A00/00\n\n"
                .'Pastikan nomor HP dan blok rumah sesuai dengan data warga.';

            $this->sendMessage($chatId, $reply);

            return true;
        }

        $registration = $this->registrationInput->parse($text);

        if ($registration === null) {
            $this->sendMessage(
                $chatId,
                "❌ Format tidak sesuai.\n\n"
                ."Gunakan format dua baris:\n"
                ."No HP: 081234567890\n"
                .'Blok: A00/00'
            );

            return true;
        }

        $phone = $registration['phone'];
        $block = $registration['block'];

        try {
            $warga = WargaModel::where('no_telp', $phone)
                ->where('blok', $block)
                ->first();

            if (! $warga) {
                $this->sendMessage(
                    $chatId,
                    "❌ Registrasi gagal.\n\n"
                    .'Nomor HP atau blok rumah tidak ditemukan '
                    ."dalam database warga.\n\n"
                    .'Silakan hubungi pengurus.'
                );

                return true;
            }

            if (! empty($warga->chat_id)) {
                if ((string) $warga->chat_id === (string) $chatId) {
                    $this->sendMessage(
                        $chatId,
                        "✅ Akun Telegram Anda sudah terdaftar.\n\n"
                        ."Nama: {$warga->nama}\n"
                        ."Blok: {$warga->blok}"
                    );
                } else {
                    $this->sendMessage(
                        $chatId,
                        '⚠️ Data warga sudah terhubung '
                        ."dengan akun Telegram lain.\n\n"
                        .'Silakan hubungi pengurus untuk perubahan akun.'
                    );
                }

                return true;
            }

            $existingChat = WargaModel::where('chat_id', $chatId)
                ->where('id_warga', '<>', $warga->id_warga)
                ->exists();

            if ($existingChat) {
                $this->sendMessage(
                    $chatId,
                    '⚠️ Akun Telegram ini sudah terdaftar '
                    .'untuk data warga lain.'
                );

                return true;
            }

            $updated = WargaModel::where('id_warga', $warga->id_warga)
                ->whereNull('chat_id')
                ->update([
                    'chat_id' => $chatId,
                ]);

            if ($updated === 0) {
                $this->sendMessage(
                    $chatId,
                    '⚠️ Registrasi belum dapat diproses. '
                    .'Silakan hubungi pengurus.'
                );

                return true;
            }

            $reply = "✅ Registrasi Berhasil!\n\n"
                ."👤 Nama: {$warga->nama}\n"
                ."📱 Nomor HP: {$warga->no_telp}\n"
                ."🏠 Blok Rumah: {$warga->blok}\n\n"
                .'Akun Telegram Anda berhasil terhubung '
                ."dengan data warga.\n\n"
                .'Terima kasih.';

            $this->sendMessage($chatId, $reply);
        } catch (\Throwable $e) {
            Log::error('Telegram registration error', [
                'exception' => get_class($e),
            ]);

            $this->sendMessage(
                $chatId,
                '❌ Terjadi kesalahan sistem. Silakan coba kembali nanti.'
            );

            return false;
        }

        return true;
    }
}
