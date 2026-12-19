<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\BeginningModel;
use App\Models\IuranWargaModel;
use App\Models\LpjModel;
use App\Models\WargaModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MobileController extends Controller
{
    public function listPengurus()
    {
        $pengurus = DB::table('tb_pengurus')->where('status', 'Aktif')->get();

        return response()->json(['data' => $pengurus]);
    }

    public function listBlok()
    {
        $blok = DB::table('tb_one')->select('blok')->distinct()->orderBy('blok')->get();

        return response()->json(['data' => $blok]);
    }

    public function listWarga(Request $request)
    {
        $blok = $request->input('blok');
        $warga = WargaModel::select('id_warga', 'nama', 'blok', 'alamat_ktp', 'status_tinggal')
            ->when($blok, function ($query, $blok) {
                return $query->where('blok', $blok);
            })
            ->get();

        return response()->json(['data' => $warga]);
    }

    public function listIuranWarga(Request $request)
    {
        $blok = $request->input('blok');
        $iuranWarga = IuranWargaModel::select('id_iuran', 'blok', 'periode', 'nominal', 'tgl_bayar')
            ->when($blok, function ($query, $blok) {
                return $query->where('blok', $blok);
            })
            ->get();

        return response()->json([
            'data' => $iuranWarga,
            'success' => true,
            'message' => 'Data iuran warga berhasil diambil',
        ]);
    }

    public function saldoBulanIni()
    {
        $start = date('Y-m') . '-01';
        $end = date('Y-m-t');

        $beginning = (float) (BeginningModel::where('periode', $start)->value('nominal') ?? 0);

        $data = LpjModel::whereBetween('tgl_transaksi', [$start, $end])
            ->selectRaw("
                COALESCE(SUM(CASE WHEN jenis = 'Masuk' THEN nominal ELSE 0 END), 0) as total_masuk,
                COALESCE(SUM(CASE WHEN jenis = 'Keluar' THEN nominal ELSE 0 END), 0) as total_keluar
            ")
            ->first();

        $totalMasuk = (float) ($data->total_masuk ?? 0);
        $totalKeluar = (float) ($data->total_keluar ?? 0);
        $saldo = $beginning + $totalMasuk - $totalKeluar;

        return response()->json([
            'data' => [
                'saldo' => $saldo,
                'masuk' => $totalMasuk,
                'keluar' => $totalKeluar,
                'success' => true,
                'message' => 'Saldo bulan ini berhasil diambil',
            ],
        ]);
    }
}
