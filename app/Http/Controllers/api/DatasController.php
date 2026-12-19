<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\WargaModel;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DatasController extends Controller
{
    public function insWarga(Request $request)
    {
        $blok = strtoupper(trim((string) $request->blok));

        $cekDouble = WargaModel::where('blok', $blok)
            ->where('status_warga', 'Terdaftar')
            ->count();

        if ($cekDouble > 0) {
            return [
                'success' => false,
                'message' => 'Data sudah ada.',
            ];
        }

        $insWarga = WargaModel::create([
            'id_warga' => (string) Str::uuid(),
            'no_kk' => $request->no_kk,
            'no_ktp' => $request->no_ktp,
            'nama' => $request->nama,
            'alamat_ktp' => $request->alamat,
            'blok' => $blok,
            'jenis_kelamin' => $request->jk,
            'status_tinggal' => $request->status_tinggal,
            'no_telp' => $request->no_telp,
            'status_warga' => 'Terdaftar',
            'keterangan' => $request->keterangan,
            'input_by' => $request->user()->name,
        ]);

        if ($insWarga) {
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

    public function listWarga(Request $request)
    {
        $draw = $request->input('draw');
        $search = $request->input('search.value', '');
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);

        $status_tinggal = $request->input('status_tinggal', 'All');
        $liststatus = ($status_tinggal === 'All' || !$status_tinggal)
            ? ['Stay', 'Kontrak', 'Kos', 'Singgah']
            : [$status_tinggal];

        $baseQuery = WargaModel::whereIn('status_tinggal', $liststatus)
            ->where(function ($q) use ($search) {
                $q->where('nama', 'like', '%' . $search . '%')
                    ->orWhere('no_kk', 'like', '%' . $search . '%')
                    ->orWhere('no_ktp', 'like', '%' . $search . '%')
                    ->orWhere('blok', 'like', '%' . $search . '%')
                    ->orWhere('status_tinggal', 'like', '%' . $search . '%');
            });

        $count = (clone $baseQuery)->count();

        $datas = $baseQuery
            ->orderBy('blok', 'asc')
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

    public function edtWarga(Request $request)
    {
        $edtWarga = WargaModel::where('id_warga', $request->e_id_warga)
            ->update([
                'no_kk' => $request->e_no_kk,
                'no_ktp' => $request->e_no_ktp,
                'nama' => $request->e_nama,
                'alamat_ktp' => $request->e_alamat,
                'blok' => strtoupper(trim((string) $request->e_blok)),
                'jenis_kelamin' => $request->e_jk,
                'status_tinggal' => $request->e_status_tinggal,
                'no_telp' => $request->e_no_telp,
                'status_warga' => $request->e_status_warga,
                'keterangan' => $request->e_keterangan,
            ]);

        if ($edtWarga) {
            return [
                'success' => true,
                'message' => 'Data berhasil diubah',
            ];
        }

        return [
            'success' => false,
            'message' => 'Data gagal diubah',
        ];
    }
}
