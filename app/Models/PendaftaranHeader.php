<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PendaftaranHeader extends Model
{
    protected $fillable = ['instansi_id', 'kuartal_id', 'surat_rekomendasi', 'total', 'status_pembayaran'];

    public function instansi(): BelongsTo
    {
        return $this->belongsTo(Instansi::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(PendaftaranDetail::class, 'header_id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'header_id');
    }
}
