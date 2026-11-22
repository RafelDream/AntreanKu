<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Antrean extends Model
{
    protected $table = 'antrean';

    protected $fillable = [
        'pasien_id',
        'nomor_antrean',
        'tanggal_antrean',
        'status',
        'is_sisipan',
        'jumlah_panggilan',
        'token',
    ];

    protected $casts = [
        'tanggal_antrean' => 'date',
        'is_sisipan' => 'boolean',
    ];

    public function pasien()
    {
        return $this->belongsTo(Pasien::class);
    }

    protected function nomorTampil(): Attribute
    {
        return Attribute::get(
            fn () => 'A-' . str_pad((string) $this->nomor_antrean, 2, '0', STR_PAD_LEFT)
        );
    }
}

