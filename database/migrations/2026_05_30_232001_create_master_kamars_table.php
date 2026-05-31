<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_kamars', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kamar');
            $table->integer('kapasitas');
            $table->integer('terisi')->default(0);
            $table->enum('gender_tipe', ['L', 'P']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_kamars');
    }
};
