<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['header_id', 'jumlah_tagihan', 'status'])]
class Invoice extends Model
{
    use HasFactory;

    public function header(): BelongsTo
    {
        return $this->belongsTo(PendaftaranHeader::class, 'header_id');
    }
}
