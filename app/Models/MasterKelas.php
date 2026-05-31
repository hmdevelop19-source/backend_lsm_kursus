<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterKelas extends Model
{
    use HasFactory;

    protected $fillable = ['nama_kelas', 'tingkat_id', 'kapasitas', 'terisi'];
}
