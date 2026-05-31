<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MasterKamar;
use App\Models\MasterKelas;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // Kamar Laki-laki
        MasterKamar::create(['nama_kamar' => 'Asrama Putra 1', 'kapasitas' => 2, 'gender_tipe' => 'L']);
        MasterKamar::create(['nama_kamar' => 'Asrama Putra 2', 'kapasitas' => 2, 'gender_tipe' => 'L']);
        
        // Kamar Perempuan
        MasterKamar::create(['nama_kamar' => 'Asrama Putri A', 'kapasitas' => 2, 'gender_tipe' => 'P']);
        MasterKamar::create(['nama_kamar' => 'Asrama Putri B', 'kapasitas' => 2, 'gender_tipe' => 'P']);

        // Kelas Tingkat 1
        MasterKelas::create(['nama_kelas' => 'Kelas 1A', 'tingkat_id' => 1, 'kapasitas' => 3]);
        MasterKelas::create(['nama_kelas' => 'Kelas 1B', 'tingkat_id' => 1, 'kapasitas' => 3]);
        
        // Kelas Tingkat 2
        MasterKelas::create(['nama_kelas' => 'Kelas 2A', 'tingkat_id' => 2, 'kapasitas' => 3]);
    }
}
