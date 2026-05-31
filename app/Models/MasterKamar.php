<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterKamar extends Model
{
    use HasFactory;

    protected $fillable = ['nama_kamar', 'kapasitas', 'terisi', 'gender_tipe'];
}
