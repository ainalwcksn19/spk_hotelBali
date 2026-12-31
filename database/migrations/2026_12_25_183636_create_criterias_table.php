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
        Schema::create('criterias', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();       // C1, C2, C3, C4
            $table->string('nama');                     // Harga Diskon, Persentase Diskon, dll.
            $table->enum('tipe', ['cost', 'benefit']);  // Sifat atribut untuk TOPSIS
            $table->decimal('bobot', 5, 2);             // Persentase bobot (40.00, 20.00, 30.00, 10.00)
            $table->text('keterangan')->nullable();     // Dasar landasan / rujukan jurnal
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('criterias');
    }
};
