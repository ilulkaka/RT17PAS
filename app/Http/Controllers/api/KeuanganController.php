<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\BeginningModel;
use App\Models\IuranWargaModel;
use App\Models\LogModel;
use App\Models\LpjModel;
use App\Models\WargaModel;
use App\Services\IuranTelegramNotifier;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class KeuanganController extends Controller
{
    public function getBlok()
    {
        return [
            'success' => true,
            'data' => IuranWargaModel::select('blok')
                ->groupBy('blok')
                ->orderBy('blok', 'asc')
                ->get(),
        ];
    }

    public function insLpj(Request $request)
    {
        $insKeuangan = LpjModel::create([
            'id_lpj' => (string) Str::uuid(),
            'tgl_transaksi' => $request->tgl_transaksi,
            'deskripsi' => $request->deskripsi,
            'jenis' => $request->jenis,
            'nominal' => $request->nominal,
            'pic' => $request->pic,
            'keterangan' => $request->keterangan,
            'input_by' => $request->user()->name,
        ]);

        if ($insKeuangan) {
            return [
                'success' => true,
                'message' => 'Data berhasil disimpan',
            ];
        }

        return [
            'success' => false,
            'message' => 'Data gagal disimpan',
        ];
    }

    public function listLpj(Request $request)
    {
        $draw = $request->input('draw');
        $search = $request->input('search.value', '');
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);

        $tgl_awal = $request->tgl_awal;
        $tgl_akhir = $request->tgl_akhir;
        $jenis = $request->input('jenis', 'All');

        $listJenis = ($jenis === 'All' || !$jenis)
            ? ['Masuk', 'Keluar']
            : [$jenis];

        $baseQuery = LpjModel::whereBetween('tgl_transaksi', [$tgl_awal, $tgl_akhir])
            ->whereIn('jenis', $listJenis)
            ->where(function ($q) use ($search) {
                $q->where('tgl_transaksi', 'like', '%' . $search . '%')
                    ->orWhere('deskripsi', 'like', '%' . $search . '%')
                    ->orWhere('jenis', 'like', '%' . $search . '%')
                    ->orWhere('nominal', 'like', '%' . $search . '%')
                    ->orWhere('pic', 'like', '%' . $search . '%');
            });

        $count = (clone $baseQuery)->count();

        $datas = $baseQuery
            ->orderBy('tgl_transaksi', 'asc')
            ->skip($start)
            ->take($length)
            ->get();

        return [
            'draw' => $draw,
            'recordsTotal' => $count,
            'recordsFiltered' => $count,
            'data' => $datas,
        ];
    }

    public function cetakLpj($tgl_awal, $tgl_akhir)
    {
        $bulanSebelumnya = Carbon::parse($tgl_awal)->subMonth()->format('F Y');
        $saldoAwal = (float) (BeginningModel::where('periode', $tgl_awal)->value('nominal') ?? 0);

        $transaksi = LpjModel::select(
            'tgl_transaksi',
            'deskripsi',
            'jenis',
            DB::raw('SUM(nominal) as nominal')
        )
            ->whereBetween('tgl_transaksi', [$tgl_awal, $tgl_akhir])
            ->groupBy('tgl_transaksi', 'deskripsi', 'jenis')
            ->orderBy('tgl_transaksi')
            ->get();

        $saldo = $saldoAwal;
        $dataTransaksi = [];

        $dataTransaksi[] = [
            'tgl_transaksi' => $tgl_awal,
            'deskripsi' => "End of $bulanSebelumnya",
            'masuk' => 0.0,
            'keluar' => 0.0,
            'saldo' => $saldoAwal,
        ];

        foreach ($transaksi as $item) {
            $masuk = $item->jenis === 'Masuk' ? (float) $item->nominal : 0.0;
            $keluar = $item->jenis === 'Keluar' ? (float) $item->nominal : 0.0;
            $saldo += $masuk - $keluar;

            $dataTransaksi[] = [
                'tgl_transaksi' => $item->tgl_transaksi,
                'deskripsi' => $item->deskripsi,
                'masuk' => $masuk,
                'keluar' => $keluar,
                'saldo' => $saldo,
            ];
        }

        $pdf = Pdf::loadView('keuangan.pdf_lpj', compact('dataTransaksi', 'tgl_awal', 'tgl_akhir'));

        return $pdf->stream('Laporan_LPJ.pdf');
    }

    public function insIuranWarga(Request $request, IuranTelegramNotifier $telegramNotifier)
    {
        try {
            $request->validate([
                'tgl_bayar' => 'required|date',
                'periode_awal' => 'required|date_format:Y-m',
                'periode_akhir' => 'required|date_format:Y-m',
                'nominal' => 'required|numeric|min:0',
                'blok' => 'required|string',
            ]);

            $tgl_bayar = $request->tgl_bayar;
            $periode_awal = $request->periode_awal;
            $periode_akhir = $request->periode_akhir;
            $nominal = (float) $request->nominal;
            $blok = strtoupper(trim((string) $request->blok));

            if (strlen($blok) !== 6) {
                return response()->json([
                    'success' => false,
                    'message' => "Blok harus terdiri dari 6 karakter, seperti 'A01/01' atau 'B01/02'.",
                ], 422);
            }

            $awal = Carbon::createFromFormat('Y-m', $periode_awal)->startOfMonth();
            $akhir = Carbon::createFromFormat('Y-m', $periode_akhir)->startOfMonth();

            if ($awal->gt($akhir)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Periode akhir tidak boleh lebih kecil dari periode awal.',
                ], 422);
            }

            $jml_bulan = $awal->diffInMonths($akhir) + 1;
            $inputor = $request->user()->name;
            $id_lpj = (string) Str::uuid();

            $insertedCount = 0;
            $existingCount = 0;
            $insertedPeriods = [];

            DB::transaction(function () use (
                $awal,
                $akhir,
                $blok,
                $tgl_bayar,
                $nominal,
                $inputor,
                $id_lpj,
                &$insertedCount,
                &$existingCount,
                &$insertedPeriods
            ) {
                $periode = $awal->copy();

                while ($periode->lte($akhir)) {
                    $periodeFormatted = $periode->format('Y-m') . '-01';

                    $existing = IuranWargaModel::where('blok', $blok)
                        ->where('periode', $periodeFormatted)
                        ->exists();

                    if ($existing) {
                        $existingCount++;
                    } else {
                        IuranWargaModel::create([
                            'id_iuran' => (string) Str::uuid(),
                            'id_lpj' => $id_lpj,
                            'tgl_bayar' => $tgl_bayar,
                            'blok' => $blok,
                            'periode' => $periodeFormatted,
                            'nominal' => $nominal,
                            'inputor' => $inputor,
                        ]);

                        $insertedPeriods[] = $periode->format('Y-m');
                        $insertedCount++;
                    }

                    $periode->addMonth();
                }

                if ($insertedCount > 0) {
                    LpjModel::create([
                        'id_lpj' => $id_lpj,
                        'tgl_transaksi' => $tgl_bayar,
                        'deskripsi' => 'Iuran Warga',
                        'jenis' => 'Masuk',
                        'nominal' => $insertedCount * $nominal,
                        'keterangan' => $blok . ' Pembayaran ' . $insertedCount . ' Bulan.',
                        'input_by' => $inputor,
                    ]);
                }
            });

            if ($insertedCount > 0) {
                try {
                    $chatIds = WargaModel::where('blok', $blok)
                        ->whereNotNull('chat_id')
                        ->pluck('chat_id')
                        ->all();

                    $telegramNotifier->notify(
                        $chatIds,
                        $tgl_bayar,
                        $insertedPeriods,
                        $blok,
                        $insertedCount * $nominal
                    );
                } catch (QueryException $e) {
                    Log::error('Failed to look up Telegram recipients for iuran notification.', [
                        'exception' => get_class($e),
                        'block' => $blok,
                    ]);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Data iuran berhasil disimpan.',
                    'data' => [
                        'blok' => $blok,
                        'jml_bulan' => $jml_bulan,
                        'berhasil_input' => $insertedCount,
                        'sudah_ada' => $existingCount,
                    ],
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Semua periode untuk blok tersebut sudah pernah diinput.',
                'data' => [
                    'blok' => $blok,
                    'jml_bulan' => $jml_bulan,
                    'berhasil_input' => 0,
                    'sudah_ada' => $existingCount,
                ],
            ], 422);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Input tidak valid.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data iuran.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function listIuranWarga(Request $request)
    {
        $draw = $request->input('draw');
        $search = $request->input('search.value', '');
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);

        $periode = $request->periode;
        $blok1 = $request->blok1;
        $periode_awal = $periode . '-01-01';
        $periode_akhir = $periode . '-12-31';

        $raw = IuranWargaModel::whereBetween('periode', [$periode_awal, $periode_akhir])
            ->select('blok', 'periode', 'nominal')
            ->when($search, function ($q) use ($search) {
                $q->where('blok', 'like', '%' . $search . '%');
            })
            ->when($blok1 && $blok1 != 'All', function ($q) use ($blok1) {
                $q->where('blok', $blok1);
            })
            ->orderBy('blok', 'asc')
            ->get();

        $grouped = $raw->groupBy('blok');
        $totalRecords = $grouped->count();
        $paginatedBloks = $grouped->keys()->slice($start, $length);

        $result = [];
        foreach ($paginatedBloks as $blok) {
            $items = $grouped[$blok];
            $row = ['blok' => $blok];

            for ($i = 1; $i <= 12; $i++) {
                $key = str_pad($i, 2, '0', STR_PAD_LEFT) . '-' . $periode;
                $row[$key] = '-';
            }

            foreach ($items as $item) {
                $bulan = date('m', strtotime($item->periode));
                $key = $bulan . '-' . $periode;
                $row[$key] = number_format($item->nominal);
            }

            $result[] = $row;
        }

        return response()->json([
            'draw' => intval($draw),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $totalRecords,
            'data' => $result,
        ]);
    }

    public function detailIuranWarga(Request $request)
    {
        $draw = $request->input('draw');
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);

        $blok = $request->blok;
        $periode = $request->periode;

        $baseQuery = IuranWargaModel::select('id_iuran', 'blok', 'periode', 'tgl_bayar', 'nominal', 'inputor')
            ->where('blok', $blok)
            ->whereYear('periode', $periode);

        $count = (clone $baseQuery)->count();

        $datas = $baseQuery
            ->orderByRaw('CAST(periode AS DATE) asc')
            ->skip($start)
            ->take($length)
            ->get();

        return [
            'draw' => $draw,
            'recordsTotal' => $count,
            'recordsFiltered' => $count,
            'data' => $datas,
        ];
    }

    public function delIuranWarga($id, Request $request)
    {
        try {
            $detailData = IuranWargaModel::where('id_iuran', $id)->first();

            if (!$detailData) {
                return response()->json([
                    'message' => 'Data iuran tidak ditemukan.',
                    'success' => false,
                ], 404);
            }

            DB::transaction(function () use ($id, $detailData, $request) {
                LogModel::create([
                    'id_log' => (string) Str::uuid(),
                    'user_id' => $request->user()->id,
                    'user_name' => $request->user()->name,
                    'activity' => 'delete',
                    'message' => json_encode([
                        'blok' => $detailData->blok,
                        'periode' => $detailData->periode,
                    ]),
                ]);

                IuranWargaModel::where('id_iuran', $id)->delete();
            });

            return [
                'message' => 'Hapus Berhasil !',
                'success' => true,
            ];
        } catch (\Throwable $e) {
            return [
                'message' => 'Gagal Hapus: ' . $e->getMessage(),
                'success' => false,
            ];
        }
    }

    public function previewClosing(Request $request)
    {
        try {
            $request->validate([
                'periode' => 'required|date_format:Y-m',
            ]);

            $summary = $this->hitungRingkasanClosing($request->periode);

            return response()->json([
                'success' => true,
                'data' => $summary,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Periode tidak valid.',
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat ringkasan closing.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function prosesClosing(Request $request)
    {
        try {
            $request->validate([
                'periode' => 'required|date_format:Y-m',
                'overwrite' => 'nullable|boolean',
            ]);

            $overwrite = $request->boolean('overwrite');
            $user = $request->user();
            $summary = $this->hitungRingkasanClosing($request->periode);

            if ($summary['already_exists'] && !$overwrite) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data beginning untuk periode ' . $summary['next_periode_label'] . ' sudah ada di tb_beginning. Aktifkan opsi timpa jika ingin memperbarui nilainya.',
                    'data' => $summary,
                ], 422);
            }

            $record = null;
            $action = 'closing_insert';

            DB::transaction(function () use ($summary, $user, &$record, &$action) {
                $existing = BeginningModel::where('periode', $summary['next_periode'])->first();

                if ($existing) {
                    $existing->update([
                        'nominal' => $summary['saldo_akhir'],
                        'input_by' => $user->name,
                    ]);
                    $record = $existing;
                    $action = 'closing_update';
                } else {
                    $nextSeq = ((int) BeginningModel::max('seq')) + 1;
                    $record = BeginningModel::create([
                        'id_beginning' => (string) Str::uuid(),
                        'periode' => $summary['next_periode'],
                        'nominal' => $summary['saldo_akhir'],
                        'seq' => $nextSeq,
                        'input_by' => $user->name,
                    ]);
                    $action = 'closing_insert';
                }

                LogModel::create([
                    'id_log' => (string) Str::uuid(),
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'activity' => $action,
                    'message' => json_encode([
                        'closing_periode' => $summary['periode'],
                        'next_periode' => $summary['next_periode'],
                        'saldo_awal' => $summary['saldo_awal'],
                        'total_masuk' => $summary['total_masuk'],
                        'total_keluar' => $summary['total_keluar'],
                        'saldo_akhir' => $summary['saldo_akhir'],
                    ]),
                ]);
            });

            $message = $action === 'closing_update'
                ? 'Closing berhasil! Beginning periode ' . $summary['next_periode_label'] . ' berhasil diperbarui di tb_beginning.'
                : 'Closing berhasil! Saldo akhir ' . $summary['periode_label'] . ' disimpan sebagai beginning ' . $summary['next_periode_label'] . ' di tb_beginning.';

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'summary' => $summary,
                    'beginning' => $record,
                    'action' => $action,
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Input tidak valid.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat proses closing.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function listBeginning(Request $request)
    {
        $draw = $request->input('draw');
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 12);
        $search = $request->input('search.value', '');

        $baseQuery = BeginningModel::when($search, function ($q) use ($search) {
            $q->where('periode', 'like', '%' . $search . '%')
                ->orWhere('input_by', 'like', '%' . $search . '%');
        });

        $count = (clone $baseQuery)->count();

        $datas = $baseQuery
            ->orderBy('periode', 'desc')
            ->skip($start)
            ->take($length)
            ->get();

        return [
            'draw' => $draw,
            'recordsTotal' => $count,
            'recordsFiltered' => $count,
            'data' => $datas,
        ];
    }

    private function hitungRingkasanClosing(string $periode): array
    {
        $closingStart = Carbon::createFromFormat('!Y-m', $periode)->startOfMonth();
        $closingEnd = $closingStart->copy()->endOfMonth();
        $nextMonth = $closingStart->copy()->addMonth()->startOfMonth();

        $startDate = $closingStart->toDateString();
        $endDate = $closingEnd->toDateString();
        $nextPeriode = $nextMonth->toDateString();

        $saldoAwal = (float) (BeginningModel::where('periode', $startDate)->value('nominal') ?? 0);
        $hasBeginningAwal = BeginningModel::where('periode', $startDate)->exists();

        $agregat = LpjModel::whereBetween('tgl_transaksi', [$startDate, $endDate])
            ->selectRaw("
                COALESCE(SUM(CASE WHEN jenis = 'Masuk' THEN nominal ELSE 0 END), 0) as total_masuk,
                COALESCE(SUM(CASE WHEN jenis = 'Keluar' THEN nominal ELSE 0 END), 0) as total_keluar,
                COUNT(*) as jumlah_transaksi
            ")
            ->first();

        $totalMasuk = (float) ($agregat->total_masuk ?? 0);
        $totalKeluar = (float) ($agregat->total_keluar ?? 0);
        $jumlahTransaksi = (int) ($agregat->jumlah_transaksi ?? 0);
        $saldoAkhir = $saldoAwal + $totalMasuk - $totalKeluar;

        $existingNext = BeginningModel::where('periode', $nextPeriode)->first();

        $closingLabel = $closingStart->locale('id')->translatedFormat('F Y');
        $nextLabel = $nextMonth->locale('id')->translatedFormat('F Y');

        return [
            'periode' => $periode,
            'periode_label' => $closingLabel,
            'tgl_awal' => $startDate,
            'tgl_akhir' => $endDate,
            'next_periode' => $nextPeriode,
            'next_periode_label' => $nextLabel,
            'has_beginning_awal' => $hasBeginningAwal,
            'saldo_awal' => $saldoAwal,
            'total_masuk' => $totalMasuk,
            'total_keluar' => $totalKeluar,
            'jumlah_transaksi' => $jumlahTransaksi,
            'saldo_akhir' => $saldoAkhir,
            'already_exists' => $existingNext !== null,
            'existing_nominal' => $existingNext ? (float) $existingNext->nominal : null,
            'existing_input_by' => $existingNext?->input_by,
        ];
    }
}
