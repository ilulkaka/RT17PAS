<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnggotaKeluargaModel extends Model
{
    protected $table = 'tb_anggota_keluarga';
    protected $primaryKey = 'id_anggota_keluarga';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [
        'id_anggota_keluarga',
        'no_kk',
        'no_ktp',
        'nama',
        'jenis_kelamin',
        'hubungan',
        'tgl_lahir',
        'keterangan',
    ];
}
