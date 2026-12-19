<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Dashboard extends Controller
{
    public function get_dataDashboard(Request $request)
    {
        $saldo = DB::select("
            SELECT
                COALESCE((
                    SELECT nominal
                    FROM tb_beginning
                    WHERE periode = DATE_FORMAT(CURDATE(), '%Y-%m-01')
                    LIMIT 1
                ), 0)
                + COALESCE((
                    SELECT SUM(nominal)
                    FROM tb_lpj
                    WHERE jenis = 'Masuk'
                    AND tgl_transaksi >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
                    AND tgl_transaksi < DATE_ADD(
                        DATE_FORMAT(CURDATE(), '%Y-%m-01'),
                        INTERVAL 1 MONTH
                    )
                ), 0)
                - COALESCE((
                    SELECT SUM(nominal)
                    FROM tb_lpj
                    WHERE jenis = 'Keluar'
                    AND tgl_transaksi >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
                    AND tgl_transaksi < DATE_ADD(
                        DATE_FORMAT(CURDATE(), '%Y-%m-01'),
                        INTERVAL 1 MONTH
                    )
                ), 0) AS saldo
        ");

        $wargaTerdaftar = DB::table('tb_warga')
            ->where('status_warga', 'Terdaftar')
            ->count();

        $pemasukanBulanIni = DB::select("
            SELECT COALESCE(SUM(nominal), 0) AS total_masuk
            FROM tb_lpj
            WHERE jenis = 'Masuk'
            AND MONTH(tgl_transaksi) = MONTH(CURRENT_DATE)
            AND YEAR(tgl_transaksi) = YEAR(CURRENT_DATE)
        ");

        $pengeluaranBulanIni = DB::select("
            SELECT COALESCE(SUM(nominal), 0) AS total_keluar
            FROM tb_lpj
            WHERE jenis = 'Keluar'
            AND MONTH(tgl_transaksi) = MONTH(CURRENT_DATE)
            AND YEAR(tgl_transaksi) = YEAR(CURRENT_DATE)
        ");

        return [
            'success' => true,
            'saldo' => $saldo[0]->saldo ?? 0,
            'pemasukanBulanIni' => $pemasukanBulanIni[0]->total_masuk ?? 0,
            'pengeluaranBulanIni' => $pengeluaranBulanIni[0]->total_keluar ?? 0,
            'wargaTerdaftar' => $wargaTerdaftar,
        ];
    }
}
