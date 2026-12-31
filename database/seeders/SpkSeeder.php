<?php

namespace Database\Seeders;

use App\Models\Criteria;
use App\Models\Hotel;
use Illuminate\Database\Seeder;

class SpkSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed 4 Kriteria Default (Opsi A — Sufarnap & Sudarto, 2022)
        $criterias = [
            [
                'kode' => 'C1',
                'nama' => 'Harga Diskon',
                'tipe' => 'cost',
                'bobot' => 40.00,
                'keterangan' => 'Sufarnap & Sudarto (2022) - bobot harga kamar 0,4',
            ],
            [
                'kode' => 'C2',
                'nama' => 'Persentase Diskon',
                'tipe' => 'benefit',
                'bobot' => 20.00,
                'keterangan' => 'Adaptasi Sufarnap & Sudarto (2022) - bobot kriteria pendukung 0,2',
            ],
            [
                'kode' => 'C3',
                'nama' => 'Rating Tamu',
                'tipe' => 'benefit',
                'bobot' => 30.00,
                'keterangan' => 'Adaptasi Sufarnap & Sudarto (2022) - bobot fasilitas/kualitas 0,3',
            ],
            [
                'kode' => 'C4',
                'nama' => 'Skor Lokasi / Jarak',
                'tipe' => 'benefit',
                'bobot' => 10.00,
                'keterangan' => 'Sufarnap & Sudarto (2022) - bobot jarak hotel 0,1',
            ],
        ];

        foreach ($criterias as $item) {
            Criteria::updateOrCreate(['kode' => $item['kode']], $item);
        }

        // 2. Seed 150 Hotel dari database/data/hotels_150.csv
        $path = database_path('data/hotels_150.csv');
        if (!file_exists($path)) {
            $this->command->error("File CSV tidak ditemukan di: {$path}");
            return;
        }

        $handle = fopen($path, 'r');
        fgetcsv($handle); // Lewati baris header

        $count = 0;
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 8) {
                continue;
            }

            Hotel::updateOrCreate(
                ['kode' => trim($row[0])],
                [
                    'nama_hotel' => trim($row[1]),
                    'lokasi' => trim($row[2]),
                    'harga_diskon' => (float) $row[3],
                    'persentase_diskon' => (float) $row[4],
                    'rating_tamu' => (float) $row[5],
                    'jarak_km' => $row[6] !== '' ? (float) $row[6] : null,
                    'skor_lokasi' => (int) $row[7],
                ]
            );
            $count++;
        }

        fclose($handle);
        $this->command->info("Berhasil seed 4 kriteria dan {$count} data hotel.");
    }
}