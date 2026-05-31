<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Instansi extends Model
{
    protected $fillable = ['user_id', 'nama_instansi', 'npsn'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pendaftaranHeaders()
    {
        return $this->hasMany(PendaftaranHeader::class, 'instansi_id');
    }
}
