<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\LpjModel;
use App\Models\LogModel;
use App\Models\BeginningModel;
use App\Models\IuranWargaModel;
use PDF;
use Carbon\Carbon;

class KeuanganController extends Controller
{
    public function getBlok(){
        return [
            "success"=>true,
            "data"=>IuranWargaModel::select('blok')->groupBy('blok')->orderBy('blok','asc')->get(),
        ];
    }

    public function insLpj (Request $request)
    {
        // dd($request->all());

        $insKeuangan = LpjModel::create([
            'id_lpj' => str::uuid(),
            'tgl_transaksi' => $request->tgl_transaksi,
            'deskripsi' => $request->deskripsi,
            'jenis' => $request->jenis,
            'nominal' => $request->nominal,
            'pic' => $request->pic,
            'keterangan' => $request->keterangan,
            'input_by' => $request->user()->name,
        ]);

        if ($insKeuangan) {
            return
            [
                'success' => true,
                'message' => 'Data berhasil disimpan',
            ];
        } else {
            return
            [
                'success' => false,
                'message' => 'Data gagal disimpan',
            ];
        }
    }

    public function listLpj (Request $request)
    {
        // dd($request->all());
        $draw = $request->input('draw');
        $search = $request->input('search')['value'];
        $start = (int) $request->input('start');
        $length = (int) $request->input('length');

        $tgl_awal = $request->tgl_awal;
        $tgl_akhir = $request->tgl_akhir;
        $jenis = $request->jenis;

        $listJenis = [];

        if ($jenis == 'All') {
            $listJenis = ['Masuk', 'Keluar'];
        } else {
            $listJenis = [$jenis];
        }

        $datas = LpjModel::whereBetween('tgl_transaksi',[$tgl_awal, $tgl_akhir])->whereIn('jenis',$listJenis)
            ->where(function ($q) use ($search) {
                $q
                    ->where('tgl_transaksi', 'like', '%' . $search . '%')
                    ->orwhere('deskripsi', 'like', '%' . $search . '%')
                    ->orwhere('jenis', 'like', '%' . $search . '%')
                    ->orwhere('nominal', 'like', '%' . $search . '%')
                    ->orwhere('pic', 'like', '%' . $search . '%');
            })
            ->orderBy('tgl_transaksi', 'asc')
            ->skip($start)
            ->take($length)
            ->get();

        $count = LpjModel::whereBetween('tgl_transaksi',[$tgl_awal, $tgl_akhir])->whereIn('jenis',$listJenis)
        ->where(function ($q) use ($search) {
            $q
                ->where('tgl_transaksi', 'like', '%' . $search . '%')
                ->orwhere('deskripsi', 'like', '%' . $search . '%')
                ->orwhere('jenis', 'like', '%' . $search . '%')
                ->orwhere('nominal', 'like', '%' . $search . '%')
                ->orwhere('pic', 'like', '%' . $search . '%');
        })
            ->count();

        return [
            'draw' => $draw,
            'recordsTotal' => $count,
            'recordsFiltered' => $count,
            'data' => $datas,
        ];
    }

    public function cetakLpj ($tgl_awal, $tgl_akhir)
    {
        // $tgl_awal = $tgl_awal ?? '2025-02-01';
        $bulanSebelumnya = Carbon::parse($tgl_awal)->subMonth()->format('F Y'); // Contoh: "January 2025"
        // Ambil saldo awal
    $saldoAwal = BeginningModel::where('periode', $tgl_awal)->value('nominal') ?? 0;

    // Ambil transaksi dalam rentang tanggal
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


    // Hitung saldo berjalan
    $saldo = $saldoAwal;
    $dataTransaksi = [];

    // Tambahkan saldo awal ke array
    $dataTransaksi[] = [
        'tgl_transaksi' => $tgl_awal,
        'deskripsi' => "End of $bulanSebelumnya",
        'masuk' => 0,
        'keluar' => 0,
        'saldo' => number_format($saldoAwal, 2, ',', '.') // Format angka
    ];

    // Loop transaksi untuk hitung saldo
    foreach ($transaksi as $item) {
        $masuk = $item->jenis === 'Masuk' ? $item->nominal : 0;
        $keluar = $item->jenis === 'Keluar' ? $item->nominal : 0;
        $saldo += $masuk - $keluar;

        $dataTransaksi[] = [
            'tgl_transaksi' => $item->tgl_transaksi,
            'deskripsi' => $item->deskripsi,
            'masuk' => number_format($masuk, 2, ',', '.'),
            'keluar' => number_format($keluar, 2, ',', '.'),
            'saldo' => number_format($saldo, 2, ',', '.')
        ];
    }

    // Generate PDF tanpa menyimpan
    $pdf = Pdf::loadView('keuangan.pdf_lpj', compact('dataTransaksi', 'tgl_awal', 'tgl_akhir'));

    return $pdf->stream('Laporan_LPJ.pdf'); // Tampilkan langsung di browser
    }

    /*
    public function insIuranWarga (Request $request)
    {
        // dd($request->all());

        $tgl_bayar = $request->tgl_bayar;
        $blok = $request->blok;
        $periode_awal = $request->periode_awal;
        $periode_akhir = $request->periode_akhir;
        $nominal = $request->nominal;
        // dd($request->user()->name);

        // Konversi ke objek tanggal
        $awal = Carbon::createFromFormat('Y-m', $periode_awal)->startOfMonth();
        $akhir = Carbon::createFromFormat('Y-m', $periode_akhir)->startOfMonth();

        if ($awal->equalTo($akhir)) {
            // Insert satu record
            $insKeuangan = IuranWargaModel::create([
                'id_iuran' => str::uuid(),
                'tgl_bayar' => $tgl_bayar,
                'blok' => $blok,
                'periode' => $awal->format('Y-m').'-01',
                'nominal' => $nominal,
                'inputor' => ($request->user()->name),
            ]);
        } else {
            // Insert sesuai jumlah bulan antara awal dan akhir
            while ($awal <= $akhir) {
                $insKeuangan = IuranWargaModel::create([
                    'id_iuran' => str::uuid(),
                    'tgl_bayar' => $tgl_bayar,
                    'blok' => $blok,
                    'periode' => $awal->format('Y-m').'-01',
                    'nominal' => $nominal,
                    'inputor' => ($request->user()->name),
                ]);

                $awal->addMonth(); // tambahkan 1 bulan
            }
        }


        if ($insKeuangan) {
            return
            [
                'success' => true,
                'message' => 'Data berhasil disimpan',
            ];
        } else {
            return
            [
                'success' => false,
                'message' => 'Data gagal disimpan',
            ];
        }
    }*/

    // public function insIuranWarga(Request $request)
    // {
    //     dd($request->all());
    //     $tgl_bayar = $request->tgl_bayar;
    //     $periode_awal = $request->periode_awal;
    //     $periode_akhir = $request->periode_akhir;
    //     $nominal = $request->nominal;
    //     $blok = $request->blok;

    //     $id_lpj = str::uuid();

    //     if (strlen($request->blok) !== 6) {
    //         return ['message' => "Blok harus terdiri dari 6 karakter, seperti 'A01/01' atau 'B01/02'.",
    //             'success' => false,
    //         ];
    //     }
        

    //     $awal = Carbon::createFromFormat('Y-m', $periode_awal)->startOfMonth();
    //     $akhir = Carbon::createFromFormat('Y-m', $periode_akhir)->startOfMonth();

    //     $inputor = $request->user()->name;
    //     $inserted = false;

    //     while ($awal <= $akhir) {
    //         $periodeFormatted = $awal->format('Y-m').'-01';

    //         // Cek apakah data dengan blok dan periode sudah ada
    //         $existing = IuranWargaModel::where('blok', $blok)
    //                     ->where('periode', $periodeFormatted)
    //                     ->exists();

    //         if (!$existing) {
    //             // Jika belum ada, insert
    //             IuranWargaModel::create([
    //                 'id_iuran' => Str::uuid(),
    //                 'id_lpj'   => $id_lpj, 
    //                 'tgl_bayar' => $tgl_bayar,
    //                 'blok' => $blok,
    //                 'periode' => $periodeFormatted,
    //                 'nominal' => $nominal,
    //                 'inputor' => $inputor,
    //             ]);
    //             $inserted = true;
    //         }

    //         $awal->addMonth(); // tambahkan 1 bulan
    //     }
        
    //     if ($inserted) {
    //         $insKeuangan = LpjModel::create([
    //             'id_lpj' => $id_lpj,
    //             'tgl_transaksi' => $request->tgl_transaksi,
    //             'deskripsi' => 'Iuran Warga',
    //             'jenis' => 'Masuk',
    //             'nominal' => $request->i_total,
    //             // 'pic' => $request->pic,
    //             'keterangan' => $request->blok . " Pembayaran " . $request->jml_bulan . " Bulan.",
    //             'input_by' => $request->user()->name,
    //         ]);

    //         return [
    //             'success' => true,
    //             'message' => 'Data berhasil disimpan (yang belum pernah ada)',
    //         ];
    //     } else {
    //         return [
    //             'success' => false,
    //             'message' => 'Semua data sudah pernah diinput, tidak ada yang ditambahkan',
    //         ];
    //     }
    // }

    public function insIuranWarga(Request $request)
    {
        // dd($request->all());
        try {

            // $request->validate([
            //     'tgl_bayar'     => 'required|date',
            //     'tgl_transaksi' => 'required|date',
            //     'periode_awal'  => 'required|date_format:Y-m',
            //     'periode_akhir' => 'required|date_format:Y-m',
            //     'nominal'       => 'required|numeric|min:0',
            //     'i_total'       => 'required|numeric|min:0',
            //     'blok'          => 'required|string',
            // ]);

            $tgl_bayar     = $request->tgl_bayar;
            $periode_awal  = $request->periode_awal;
            $periode_akhir = $request->periode_akhir;
            $nominal       = $request->nominal;
            $blok          = $request->blok;

            // Validasi blok
            if (strlen($blok) !== 6) {
                return response()->json([
                    'success' => false,
                    'message' => "Blok harus terdiri dari 6 karakter, seperti 'A01/01' atau 'B01/02'.",
                ], 422);
            }

            // Periode
            $awal = Carbon::createFromFormat('Y-m', $periode_awal)
                ->startOfMonth();

            $akhir = Carbon::createFromFormat('Y-m', $periode_akhir)
                ->startOfMonth();

            // Periode akhir tidak boleh lebih kecil dari periode awal
            if ($awal->gt($akhir)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Periode akhir tidak boleh lebih kecil dari periode awal.',
                ], 422);
            }

            // Hitung jumlah bulan
            $jml_bulan = $awal->diffInMonths($akhir) + 1;

            $inputor = $request->user()->name;

            /*
            * Satu ID LPJ untuk seluruh pembayaran
            */
            $id_lpj = (string) Str::uuid();

            $insertedCount = 0;
            $existingCount = 0;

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
                $request,
                $jml_bulan
            ) {

                $periode = $awal->copy();

                while ($periode->lte($akhir)) {

                    $periodeFormatted = $periode->format('Y-m') . '-01';

                    // Cek apakah sudah pernah ada
                    $existing = IuranWargaModel::where('blok', $blok)
                        ->where('periode', $periodeFormatted)
                        ->exists();

                    if ($existing) {

                        $existingCount++;

                    } else {

                        IuranWargaModel::create([
                            'id_iuran'  => (string) Str::uuid(),
                            'id_lpj'    => $id_lpj,
                            'tgl_bayar' => $tgl_bayar,
                            'blok'      => $blok,
                            'periode'   => $periodeFormatted,
                            'nominal'   => $nominal,
                            'inputor'   => $inputor,
                        ]);

                        $insertedCount++;
                    }

                    $periode->addMonth();
                }

                /*
                * Buat LPJ hanya jika ada iuran yang berhasil
                * ditambahkan.
                */
                if ($insertedCount > 0) {

                    LpjModel::create([
                        'id_lpj'          => $id_lpj,
                        'tgl_transaksi'   => $tgl_bayar,
                        'deskripsi'       => 'Iuran Warga',
                        'jenis'           => 'Masuk',
                        'nominal'         => $request->i_total,
                        'keterangan'      => $blok
                            . ' Pembayaran '
                            . $jml_bulan
                            . ' Bulan.',
                        'input_by'        => $inputor,
                    ]);
                }
            });

            /*
            * Response
            */
            if ($insertedCount > 0) {

                return response()->json([
                    'success' => true,
                    'message' => 'Data iuran berhasil disimpan.',
                    'data' => [
                        'blok'           => $blok,
                        'jml_bulan'      => $jml_bulan,
                        'berhasil_input' => $insertedCount,
                        'sudah_ada'      => $existingCount,
                    ],
                ]);

            }

            return response()->json([
                'success' => false,
                'message' => 'Semua periode untuk blok tersebut sudah pernah diinput.',
                'data' => [
                    'blok'           => $blok,
                    'jml_bulan'      => $jml_bulan,
                    'berhasil_input' => 0,
                    'sudah_ada'      => $existingCount,
                ],
            ], 422);

        } catch (\Throwable $e) {

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data iuran.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }


    public function listIuranWarga(Request $request)
    {
        // dd($request->all());
        $draw = $request->input('draw');
        $search = $request->input('search')['value'];
        $start = (int) $request->input('start');
        $length = (int) $request->input('length');

        $periode = $request->periode;
        $blok1 = $request->blok1;
        $periode_awal = $periode . '-01-01';
        $periode_akhir = $periode . '-12-31';

        // Ambil semua data terlebih dahulu, lalu group by blok
        $query = IuranWargaModel::whereBetween('periode', [$periode_awal, $periode_akhir])
            ->select('blok', 'periode', 'nominal')
            ->when($search, function ($q) use ($search) {
                $q->where('blok', 'like', '%' . $search . '%');
            })
            ->when($blok1 && $blok1 != 'All', function ($q) use ($blok1) {
                $q->where('blok', $blok1);
            })
            ->orderBy('blok', 'asc');

        $raw = $query->get();

        // Kelompokkan berdasarkan blok
        $grouped = $raw->groupBy('blok');
        $totalRecords = $grouped->count();

        // Ambil hanya blok-blok untuk halaman saat ini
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
        $search = $request->input('search')['value'];
        $start = (int) $request->input('start');
        $length = (int) $request->input('length');

        $blok = $request->blok;
        $periode = $request->periode;

        $datas = IuranWargaModel::select('id_iuran', 'blok', 'periode', 'tgl_bayar', 'nominal', 'inputor')
            ->where('blok', $blok)
            ->whereYear('periode', $periode)
            ->orderByRaw('CAST(periode AS DATE) asc')
            ->skip($start)
            ->take($length)
            ->get();

        $count = IuranWargaModel::select('id_iuran', 'blok', 'periode', 'tgl_bayar', 'nominal', 'inputor')
            ->where('blok', $blok)
            ->whereYear('periode', $periode)
            ->count();

        return [
            'draw' => $draw,
            'recordsTotal' => $count,
            'recordsFiltered' => $count,
            'data' => $datas,
        ];
    }

    public function delIuranWarga ($id, Request $request){

        // dd($request->user()->name);

        try {
            DB::beginTransaction();

            $detailData = IuranWargaModel::where('id_iuran', $id)->first();
            $details = [
                'blok' => $detailData['blok'],
                'periode' => $detailData['periode'],
            ];

            $data = [
                'id_log' => Str::uuid(),
                'user_id' => $request->user()->id,
                'user_name' => $request->user()->name,
                'activity' => 'delete',
                'message' => json_encode($details),
            ];

            LogModel::create($data);

            $del = IuranWargaModel::where('id_iuran', $id)->delete();
            DB::commit(); // ✅ Semua berhasil, commit data

            return [
                'message' => 'Hapus Berhasil !',
                'success' => true,
            ];

        } catch (\Exception $e) {
            DB::rollBack(); // ❌ Gagal, rollback semua perubahan

            return [
                'message' => 'Gagal Update: '.$e->getMessage(),
                'success' => false,
            ];
        }


        // if ($del) {
        //     return [
        //         'success' => true,
        //         'message' => 'Data berhasil dihapus',
        //     ];
        // } else {
        //     return [
        //         'success' => false,
        //         'message' => 'Data gagal dihapus',
        //     ];
        // }
    }

}
