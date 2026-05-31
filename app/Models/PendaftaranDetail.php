<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PendaftaranDetail extends Model
{
    protected $fillable = [
        'header_id', 'nama_siswa', 'gender', 'tingkat_id', 
        'kelas_id', 'kamar_id', 'status_alokasi_kelas', 'status_alokasi_kamar'
    ];

    public function pendaftaranHeader()
    {
        return $this->belongsTo(PendaftaranHeader::class, 'header_id');
    }

    public function kelas()
    {
        return $this->belongsTo(MasterKelas::class, 'kelas_id');
    }

    public function kamar()
    {
        return $this->belongsTo(MasterKamar::class, 'kamar_id');
    }
}
