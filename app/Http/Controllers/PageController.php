<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PageController extends Controller
{
    public function login()
    {
        return view('login-page');
    }

    public function guest()
    {
        return view('userPage.guest');
    }

    public function home()
    {
        return view('userPage.dashboard');
    }

    public function profile()
    {
        return view('userPage.userprofil');
    }

    public function underMaintenance()
    {
        return view('undermaintenance');
    }

    // ==================== Admin ====================
    public function userlist()
    {
        return view('admin.userlist');
    }

    public function register()
    {
        return view('admin.register');
    }

    // ==================== Data Warga ====================
    public function listWarga()
    {
        return view('datas.list_warga');
    }

    // ==================== Keuangan ====================
    public function frmIuranWarga()
    {
        return view('keuangan.frm_iuran_warga');
    }

    public function frmLpj()
    {
        return view('keuangan.frm_lpj');
    }

    public function listLpj()
    {
        return view('keuangan.list_lpj');
    }

    public function closing()
    {
        return view('keuangan.closing');
    }

    public function listIuranWarga()
    {
        return view('guest.list_iuran_warga');
    }

    public function pdfListIuran($periode, Request $request)
    {
        $blok = $request->query('blok', 'All');

        $iuran = DB::table('tb_iuran')
            ->select(
                'blok',
                DB::raw('MONTH(periode) AS bulan'),
                DB::raw('SUM(nominal) AS nominal')
            )
            ->whereYear('periode', $periode)
            ->when($blok != 'All', function ($query) use ($blok) {
                $query->where('blok', $blok);
            })
            ->groupBy('blok', DB::raw('MONTH(periode)'))
            ->orderBy('blok')
            ->orderBy(DB::raw('MONTH(periode)'))
            ->get();

        $iuranMap = [];
        foreach ($iuran as $item) {
            $iuranMap[$item->blok][$item->bulan] = $item->nominal;
        }

        $listBlok = $iuran
            ->pluck('blok')
            ->unique()
            ->sort()
            ->values();

        $pdf = Pdf::loadView('keuangan.pdf_list_iuran', compact(
            'periode',
            'blok',
            'iuranMap',
            'listBlok'
        ));

        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        $canvas = $pdf->getDomPDF()->getCanvas();
        $fontMetrics = $pdf->getDomPDF()->getFontMetrics();
        $font = $fontMetrics->getFont('Arial');

        $canvas->page_script(function (
            $pageNumber,
            $pageCount,
            $canvas,
            $fontMetrics
        ) use ($font, $periode) {
            $fontSize = 8;
            $footerLeft = 'RT 17 PAS - List Iuran Warga - Periode ' . $periode;
            $canvas->text(30, $canvas->get_height() - 25, $footerLeft, $font, $fontSize);

            $footerRight = 'Halaman ' . $pageNumber . ' dari ' . $pageCount;
            $textWidth = $fontMetrics->getTextWidth($footerRight, $font, $fontSize);
            $canvas->text(
                $canvas->get_width() - $textWidth - 30,
                $canvas->get_height() - 25,
                $footerRight,
                $font,
                $fontSize
            );
        });

        return $pdf->stream('list_iuran_' . $periode . '.pdf');
    }
}
