<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pendaftaran_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('header_id')->constrained('pendaftaran_headers')->onDelete('cascade');
            $table->string('nama_siswa');
            $table->enum('gender', ['L', 'P']);
            $table->integer('tingkat_id');
            $table->integer('kelas_id')->nullable();
            $table->integer('kamar_id')->nullable();
            $table->tinyInteger('status_alokasi_kelas')->default(0)->comment('0=Belum, 1=Sukses, 2=Waiting List');
            $table->tinyInteger('status_alokasi_kamar')->default(0)->comment('0=Belum, 1=Sukses, 2=Waiting List');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pendaftaran_details');
    }
};
