<?php

namespace App\Services;

use App\Models\WargaModel;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TelegramUpdateProcessor
{
    private const IURAN_START_YEAR = 2026;

    public function __construct(
        private TelegramRegistrationInput $registrationInput,
        private TelegramMessageSender $messageSender
    ) {}

    private function sendMessage(string|int $chatId, string $message): bool
    {
        return $this->messageSender->send($chatId, $message);
    }

    public function process(array $update): bool
    {
        Log::info('Telegram update received.', [
            'update_id' => data_get($update, 'update_id'),
            'has_message' => data_get($update, 'message') !== null,
            'has_callback_query' => data_get($update, 'callback_query') !== null,
        ]);

        if (data_get($update, 'callback_query')) {
            return $this->processCallback($update['callback_query']);
        }

        $message = data_get($update, 'message');

        if (! $message) {
            return true;
        }

        $chatId = data_get($message, 'chat.id');
        $text = trim((string) data_get($message, 'text', ''));

        if (data_get($message, 'chat.type') !== 'private' || $chatId === null || $text === '') {
            return true;
        }

        if (preg_match('/^\/(?:start|menu)(?:@[A-Za-z0-9_]+)?(?:\s|$)/i', $text)) {
            try {
                $warga = DB::table('tb_warga')->where('chat_id', $chatId)->first();
            } catch (QueryException $e) {
                Log::error('Telegram could not look up the registered resident.', [
                    'exception' => get_class($e),
                ]);

                $this->sendMessage($chatId, 'Data warga belum dapat diperiksa. Silakan coba kembali nanti.');

                return false;
            }

            if ($warga) {
                return $this->showMenu($chatId);
            }

            $reply = "👋 Selamat Datang Warga RT 17 !\n\n"
                ."Silakan masukkan Nomor HP dan Blok Rumah dalam satu baris.\n\n"
                ."Contoh:\n"
                ."08100000000 - A00/00\n\n"
                .'Pastikan nomor HP dan blok rumah sesuai dengan data warga.';

            $this->sendMessage($chatId, $reply);

            return true;
        }

        try {
            $warga = DB::table('tb_warga')->where('chat_id', $chatId)->first();

            if ($warga) {
                return $this->showMenu($chatId);
            }
        } catch (QueryException $e) {
            Log::error('Telegram could not look up the registered resident.', [
                'exception' => get_class($e),
            ]);

            $this->sendMessage($chatId, 'Data warga belum dapat diperiksa. Silakan coba kembali nanti.');

            return false;
        }

        $registration = $this->registrationInput->parse($text);

        if ($registration === null) {
            $this->sendMessage(
                $chatId,
                "❌ Format tidak sesuai.\n\n"
                ."Gunakan format satu baris:\n"
                .'08100000000 - A00/00'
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
            $this->showMenu($chatId);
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

    private function showMenu(string|int $chatId): bool
    {
        return $this->messageSender->send(
            $chatId,
            "Selamat datang di Bot RT17PAS!\n\nSilakan pilih layanan iuran:",
            [
                'inline_keyboard' => [
                    [['text' => '💰 Cek Tagihan Iuran', 'callback_data' => 'cek_tagihan']],
                    [['text' => '📋 Riwayat Pembayaran', 'callback_data' => 'riwayat']],
                    [['text' => '📊 Status Iuran', 'callback_data' => 'status_iuran']],
                    [['text' => '☎️ Hubungi Pengurus', 'callback_data' => 'hubungi_pengurus']],
                ],
            ]
        );
    }

    private function processCallback(array $callback): bool
    {
        $callbackId = data_get($callback, 'id');
        $chatId = data_get($callback, 'message.chat.id');
        $chatType = data_get($callback, 'message.chat.type');
        $action = data_get($callback, 'data');

        if (! $callbackId || ! $chatId || $chatType !== 'private') {
            return true;
        }

        $warga = DB::table('tb_warga')->where('chat_id', $chatId)->first();

        if (! $warga) {
            $this->messageSender->answerCallback($callbackId, 'Hubungkan akun warga terlebih dahulu.');
            $this->sendMessage($chatId, 'Kirim /start, lalu daftarkan akun dengan format Nomor HP - Blok.');

            return true;
        }

        $actions = [
            'cek_tagihan' => 'Cek Tagihan Iuran',
            'riwayat' => 'Riwayat Pembayaran',
            'status_iuran' => 'Status Iuran',
            'hubungi_pengurus' => 'Hubungi Pengurus',
        ];

        if (! isset($actions[$action])) {
            $this->messageSender->answerCallback($callbackId, 'Menu tidak dikenal.');

            return true;
        }

        $this->messageSender->answerCallback($callbackId);

        try {
            $reply = match ($action) {
                'cek_tagihan' => $this->getOutstandingMessage($warga),
                'riwayat' => $this->getHistoryMessage($warga),
                'status_iuran' => $this->getStatusMessage($warga),
                'hubungi_pengurus' => $this->getPengurusMessage(),
            };
        } catch (QueryException $e) {
            Log::error('Telegram menu database query failed.', [
                'exception' => get_class($e),
                'action' => $action,
            ]);
            $reply = 'Data belum dapat diambil. Silakan coba kembali nanti.';
        }

        $this->sendMessage($chatId, $reply);

        return true;
    }

    private function getIuranPayments(string $block)
    {
        $endYear = max(self::IURAN_START_YEAR, (int) now()->year);

        return DB::table('tb_iuran')
            ->where('blok', $block)
            ->whereBetween('periode', [
                self::IURAN_START_YEAR.'-01-01',
                "{$endYear}-12-31",
            ])
            ->orderBy('periode')
            ->get(['periode', 'tgl_bayar', 'nominal']);
    }

    private function getOutstandingMessage(object $warga): string
    {
        $now = now();
        $monthsDue = $this->getDuePeriods($now);
        $paidPeriods = $this->getIuranPayments($warga->blok)
            ->map(static fn ($payment) => Carbon::parse($payment->periode)->format('Y-m'))
            ->unique()
            ->all();
        $unpaidPeriods = array_values(array_diff($monthsDue, $paidPeriods));

        if (! $unpaidPeriods) {
            return "✅ Tidak ada tagihan tertunggak untuk blok {$warga->blok} sejak tahun 2026 sampai periode saat ini.";
        }

        $periods = array_map(
            static fn (string $period) => Carbon::createFromFormat('Y-m', $period)->format('m/Y'),
            $unpaidPeriods
        );
        $monthlyFee = (float) config('services.telegram.monthly_fee', 15000);

        return "💰 Tagihan Iuran Blok {$warga->blok}\n\n"
            .'Periode belum dibayar: '.implode(', ', $periods)."\n"
            .'Jumlah bulan: '.count($unpaidPeriods)."\n"
            .'Total tagihan: Rp '.number_format(count($unpaidPeriods) * $monthlyFee, 0, ',', '.');
    }

    private function getHistoryMessage(object $warga): string
    {
        $payments = $this->getIuranPayments($warga->blok);

        if ($payments->isEmpty()) {
            return "Belum ada riwayat pembayaran iuran untuk blok {$warga->blok} sejak tahun 2026.";
        }

        $rows = $payments->map(static function ($payment): string {
            return Carbon::parse($payment->periode)->format('m/Y')
                .' — dibayar '.Carbon::parse($payment->tgl_bayar)->format('d/m/Y')
                .' — Rp '.number_format((float) $payment->nominal, 0, ',', '.');
        });

        return "📋 Riwayat Pembayaran Blok {$warga->blok} Sejak Tahun 2026\n\n"
            .$rows->implode("\n");
    }

    private function getStatusMessage(object $warga): string
    {
        $now = now();
        $monthsDue = $this->getDuePeriods($now);
        $paidPeriods = $this->getIuranPayments($warga->blok)
            ->map(static fn ($payment) => Carbon::parse($payment->periode)->format('Y-m'))
            ->unique()
            ->all();
        $paidDueMonths = count(array_intersect($monthsDue, $paidPeriods));
        $unpaidCount = count($monthsDue) - $paidDueMonths;
        $monthlyFee = (float) config('services.telegram.monthly_fee', 15000);

        return "📊 Status Iuran Blok {$warga->blok} Sejak Tahun 2026\n\n"
            .'Periode sampai saat ini: '.count($monthsDue)." bulan\n"
            ."Sudah dibayar: {$paidDueMonths} bulan\n"
            ."Belum dibayar: {$unpaidCount} bulan\n"
            .'Sisa tagihan: Rp '.number_format($unpaidCount * $monthlyFee, 0, ',', '.');
    }

    private function getDuePeriods(Carbon $now): array
    {
        $periods = [];

        for ($year = self::IURAN_START_YEAR; $year <= $now->year; $year++) {
            $monthLimit = $year === $now->year ? (int) $now->month : 12;

            for ($month = 1; $month <= $monthLimit; $month++) {
                $periods[] = sprintf('%04d-%02d', $year, $month);
            }
        }

        return $periods;
    }

    private function getPengurusMessage(): string
    {
        $contacts = DB::table('tb_pengurus')
            ->where('status', 'Aktif')
            ->whereNotNull('no_telp')
            ->pluck('no_telp')
            ->filter()
            ->unique()
            ->values();

        if ($contacts->isEmpty()) {
            return 'Kontak pengurus belum tersedia. Silakan hubungi pengurus RT melalui jalur komunikasi warga.';
        }

        return "☎️ Kontak Pengurus RT17PAS:\n\n"
            .$contacts->map(static fn ($phone) => '• '.$phone)->implode("\n");
    }
}
