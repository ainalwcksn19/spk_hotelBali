<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Hotel extends Model
{
    //
    protected $fillable = [
    'kode',
    'nama_hotel',
    'lokasi',
    'harga_diskon',
    'persentase_diskon',
    'rating_tamu',
    'jarak_km',
    'skor_lokasi',
];
}
