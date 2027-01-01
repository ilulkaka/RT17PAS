<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\AnggotaKeluargaModel;
use App\Models\WargaModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatasController extends Controller
{
    public function insWarga(Request $request)
    {
        $validated = $this->validateAnggotaKeluarga($request);
        $anggotaList = $validated['anggota'] ?? [];

        $blok = strtoupper(trim((string) $request->blok));

        $cekDouble = WargaModel::where('blok', $blok)
            ->where('status_warga', 'Terdaftar')
            ->count();

        if ($cekDouble > 0) {
            return [
                'success' => false,
                'message' => 'No Blok Rumah sudah digunakan.',
            ];
        }

        DB::transaction(function () use ($request, $anggotaList, $blok) {
            WargaModel::create([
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

            $this->storeAnggotaKeluarga($anggotaList, (string) $request->no_kk);
        });

        return [
            'success' => true,
            'message' => $anggotaList
                ? 'Data warga dan anggota keluarga berhasil disimpan'
                : 'Data warga berhasil disimpan',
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
            'can_delete_warga' => $request->user()->tokenCan('admin'),
        ];
    }

    public function delWarga(string $id)
    {
        $warga = WargaModel::find($id);
        if (!$warga) {
            return [
                'success' => false,
                'message' => 'Data warga tidak ditemukan.',
            ];
        }

        $nama = $warga->nama;
        $jumlahAnggota = DB::transaction(function () use ($warga) {
            $jumlahAnggota = AnggotaKeluargaModel::where('no_kk', $warga->no_kk)->delete();
            if (!$warga->delete()) {
                throw new \RuntimeException('Data warga gagal dihapus.');
            }

            return $jumlahAnggota;
        });

        return [
            'success' => true,
            'message' => "Data warga {$nama} dan {$jumlahAnggota} anggota keluarga berhasil dihapus.",
        ];
    }

    public function listAnggotaKeluarga(Request $request)
    {
        $validated = $request->validate([
            'no_kk' => ['required', 'string'],
        ]);

        $anggota = AnggotaKeluargaModel::where('no_kk', $validated['no_kk'])
            ->orderBy('nama')
            ->get([
                'id_anggota_keluarga',
                'no_ktp',
                'nama',
                'jenis_kelamin',
                'hubungan',
                'tgl_lahir',
            ]);

        return [
            'success' => true,
            'data' => $anggota,
        ];
    }

    public function edtAnggotaKeluarga(Request $request, string $id)
    {
        $validated = $request->validate([
            'hubungan' => ['required', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16'],
            'jk' => ['required', 'in:L,P'],
            'tanggal_lahir' => ['required', 'date'],
        ]);

        $anggota = AnggotaKeluargaModel::find($id);
        if (!$anggota) {
            return [
                'success' => false,
                'message' => 'Anggota keluarga tidak ditemukan.',
            ];
        }

        $anggota->update([
            'hubungan' => $validated['hubungan'],
            'nama' => $validated['nama'],
            'no_ktp' => $validated['nik'],
            'jenis_kelamin' => $validated['jk'],
            'tgl_lahir' => $validated['tanggal_lahir'],
        ]);

        return [
            'success' => true,
            'message' => 'Data anggota keluarga berhasil diubah.',
        ];
    }

    public function delAnggotaKeluarga(string $id)
    {
        $anggota = AnggotaKeluargaModel::find($id);
        if (!$anggota) {
            return [
                'success' => false,
                'message' => 'Anggota keluarga tidak ditemukan.',
            ];
        }

        $anggota->delete();

        return [
            'success' => true,
            'message' => 'Data anggota keluarga berhasil dihapus.',
        ];
    }

    public function edtWarga(Request $request)
    {
        $validated = $this->validateAnggotaKeluarga($request);
        $anggotaList = $validated['anggota'] ?? [];
        $warga = WargaModel::where('id_warga', $request->e_id_warga)->first();

        if (!$warga) {
            return [
                'success' => false,
                'message' => 'Data warga tidak ditemukan.',
            ];
        }

        DB::transaction(function () use ($request, $anggotaList, $warga) {
            $warga->update([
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

            $this->storeAnggotaKeluarga($anggotaList, (string) $request->e_no_kk);
        });

        return [
            'success' => true,
            'message' => $anggotaList
                ? 'Data warga dan anggota keluarga berhasil diubah'
                : 'Data warga berhasil diubah',
        ];
    }

    private function validateAnggotaKeluarga(Request $request): array
    {
        return $request->validate([
            'anggota' => ['sometimes', 'array'],
            'anggota.*.hubungan' => ['required', 'string', 'max:50'],
            'anggota.*.nama' => ['required', 'string', 'max:255'],
            'anggota.*.nik' => ['required', 'digits:16'],
            'anggota.*.jk' => ['required', 'in:L,P'],
            'anggota.*.tanggal_lahir' => ['required', 'date'],
        ]);
    }

    private function storeAnggotaKeluarga(array $anggotaList, string $noKk): void
    {
        foreach ($anggotaList as $anggota) {
            AnggotaKeluargaModel::create([
                'id_anggota_keluarga' => (string) Str::uuid(),
                'no_kk' => $noKk,
                'no_ktp' => $anggota['nik'],
                'nama' => $anggota['nama'],
                'jenis_kelamin' => $anggota['jk'],
                'hubungan' => $anggota['hubungan'],
                'tgl_lahir' => $anggota['tanggal_lahir'],
            ]);
        }
    }
}
