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
        Schema::create('hotels', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();           // A1 s.d. A150
            $table->string('nama_hotel');                   // Nama hotel dari Traveloka
            $table->string('lokasi');                       // Wilayah lokasi (misal: Kuta, Bali)
            $table->decimal('harga_diskon', 15, 2);         // C1 (Cost) — dalam Rupiah
            $table->decimal('persentase_diskon', 5, 2);     // C2 (Benefit) — 0.00 s.d. 100.00 (%)
            $table->decimal('rating_tamu', 3, 1);           // C3 (Benefit) — skala 0.0 s.d. 10.0
            $table->decimal('jarak_km', 6, 2)->nullable();  // Jarak aktual (km) ke titik acuan
            $table->unsignedTinyInteger('skor_lokasi');     // C4 (Benefit) — skor konversi 1 s.d. 5
            $table->timestamps();
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hotels');
    }
};
