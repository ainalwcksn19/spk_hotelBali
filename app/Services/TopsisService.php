<?php

namespace App\Services;

use App\Models\Criteria;
use App\Models\Hotel;
use Illuminate\Support\Collection;

class TopsisService
{
    /**
     * Pemetaan kode kriteria (C1-C4) ke kolom numerik pada tabel hotels.
     *
     * @var array<string, string>
     */
    public const FIELD_MAP = [
        'C1' => 'harga_diskon',
        'C2' => 'persentase_diskon',
        'C3' => 'rating_tamu',
        'C4' => 'skor_lokasi',
    ];

    /**
     * Bobot rujukan default dalam persen (total = 100%).
     * Diadaptasi dari Sufarnap & Sudarto (2022).
     *
     * @var array<string, float>
     */
    public const DEFAULT_WEIGHTS = [
        'C1' => 40.00,
        'C2' => 20.00,
        'C3' => 30.00,
        'C4' => 10.00,
    ];

    /**
     * Menjalankan seluruh tahapan perhitungan TOPSIS dari data terbaru di database.
     *
     * Tahapan:
     * 1. Matriks Keputusan (X)
     * 2. Matriks Ternormalisasi (R) beserta pembagi Euclidean tiap kriteria
     * 3. Matriks Ternormalisasi Terbobot (Y = R x w, dengan w = bobot / 100)
     * 4. Solusi Ideal Positif (A+) dan Solusi Ideal Negatif (A-)
     * 5. Jarak Euclidean terhadap solusi ideal (D+ dan D-)
     * 6. Nilai Preferensi Kedekatan Relatif (Vi = D- / (D+ + D-)) & Perankingan
     *
     * @return array<string, mixed>
     */
    public function calculate(): array
    {
        $criteriaCollection = Criteria::all()
            ->sort(fn (Criteria $a, Criteria $b) => strnatcasecmp($a->kode, $b->kode))
            ->values();

        $hotels = Hotel::all()
            ->sort(fn (Hotel $a, Hotel $b) => strnatcasecmp($a->kode, $b->kode))
            ->values();

        $criteria = $criteriaCollection->map(function (Criteria $item) {
            $bobot = (float) $item->bobot;

            return [
                'id' => $item->id,
                'kode' => $item->kode,
                'nama' => $item->nama,
                'tipe' => strtolower($item->tipe),
                'bobot' => $bobot,
                'w' => $bobot / 100.0,
                'keterangan' => $item->keterangan,
                'field' => self::FIELD_MAP[$item->kode] ?? null,
            ];
        })->all();

        $totalBobot = array_sum(array_column($criteria, 'bobot'));
        $isBobotValid = abs($totalBobot - 100.0) < 0.01;

        // Tangani kondisi data kosong agar halaman tidak error.
        if ($hotels->isEmpty() || empty($criteria)) {
            return $this->emptyResult($criteria, $totalBobot, $isBobotValid, $hotels->count());
        }

        // ------------------------------------------------------------------
        // Tahap 1: Matriks Keputusan (X)
        // ------------------------------------------------------------------
        $matrixX = [];
        $sumSquares = array_fill_keys(array_column($criteria, 'kode'), 0.0);

        foreach ($hotels as $hotel) {
            $values = [];
            foreach ($criteria as $c) {
                $field = $c['field'];
                $val = $field !== null ? (float) ($hotel->{$field} ?? 0.0) : 0.0;
                $values[$c['kode']] = $val;
                $sumSquares[$c['kode']] += $val * $val;
            }

            $matrixX[] = [
                'hotel' => $hotel,
                'values' => $values,
            ];
        }

        // ------------------------------------------------------------------
        // Tahap 2: Pembagi Euclidean & Matriks Normalisasi (R)
        // r_ij = x_ij / sqrt(sum(x_ij^2))
        // ------------------------------------------------------------------
        $divisors = [];
        foreach ($criteria as $c) {
            $kode = $c['kode'];
            $divisors[$kode] = sqrt($sumSquares[$kode]);
        }

        $matrixR = [];
        $matrixY = [];
        $columnY = array_fill_keys(array_column($criteria, 'kode'), []);

        foreach ($matrixX as $row) {
            $rValues = [];
            $yValues = [];

            foreach ($criteria as $c) {
                $kode = $c['kode'];
                $divisor = $divisors[$kode];
                $r = $divisor > 0.0 ? ($row['values'][$kode] / $divisor) : 0.0;
                $y = $r * $c['w'];

                $rValues[$kode] = $r;
                $yValues[$kode] = $y;
                $columnY[$kode][] = $y;
            }

            $matrixR[] = [
                'hotel' => $row['hotel'],
                'values' => $rValues,
            ];

            // ------------------------------------------------------------------
            // Tahap 3: Matriks Ternormalisasi Terbobot (Y = R x w)
            // ------------------------------------------------------------------
            $matrixY[] = [
                'hotel' => $row['hotel'],
                'values' => $yValues,
            ];
        }

        // ------------------------------------------------------------------
        // Tahap 4: Solusi Ideal Positif (A+) dan Negatif (A-)
        // Benefit -> A+ = max(Y), A- = min(Y)
        // Cost    -> A+ = min(Y), A- = max(Y)
        // ------------------------------------------------------------------
        $idealPositive = [];
        $idealNegative = [];

        foreach ($criteria as $c) {
            $kode = $c['kode'];
            $col = $columnY[$kode];
            $maxVal = ! empty($col) ? max($col) : 0.0;
            $minVal = ! empty($col) ? min($col) : 0.0;

            if ($c['tipe'] === 'cost') {
                $idealPositive[$kode] = $minVal;
                $idealNegative[$kode] = $maxVal;
            } else {
                $idealPositive[$kode] = $maxVal;
                $idealNegative[$kode] = $minVal;
            }
        }

        // ------------------------------------------------------------------
        // Tahap 5: Jarak Euclidean (D+ dan D-)
        // D_i+ = sqrt(sum((y_ij - A_j+)^2))
        // D_i- = sqrt(sum((y_ij - A_j-)^2))
        //
        // Tahap 6: Nilai Preferensi Kedekatan Relatif (Vi)
        // V_i = D_i- / (D_i+ + D_i-)
        // ------------------------------------------------------------------
        $results = [];

        foreach ($matrixX as $idx => $row) {
            $yValues = $matrixY[$idx]['values'];
            $sumDiffPos = 0.0;
            $sumDiffNeg = 0.0;

            foreach ($criteria as $c) {
                $kode = $c['kode'];
                $diffPos = $yValues[$kode] - $idealPositive[$kode];
                $diffNeg = $yValues[$kode] - $idealNegative[$kode];
                $sumDiffPos += $diffPos * $diffPos;
                $sumDiffNeg += $diffNeg * $diffNeg;
            }

            $dPlus = sqrt($sumDiffPos);
            $dMinus = sqrt($sumDiffNeg);
            $denominator = $dPlus + $dMinus;
            $vi = $denominator > 0.0 ? ($dMinus / $denominator) : 0.0;

            $results[] = [
                'hotel' => $row['hotel'],
                'x' => $row['values'],
                'r' => $matrixR[$idx]['values'],
                'y' => $yValues,
                'd_plus' => $dPlus,
                'd_minus' => $dMinus,
                'denominator' => $denominator,
                'vi' => $vi,
            ];
        }

        // Urutkan peringkat dari Vi tertinggi ke terendah
        $ranking = $results;
        usort($ranking, function (array $a, array $b) {
            $cmpVi = $b['vi'] <=> $a['vi'];
            if ($cmpVi !== 0) {
                return $cmpVi;
            }

            $cmpDMinus = $b['d_minus'] <=> $a['d_minus'];
            if ($cmpDMinus !== 0) {
                return $cmpDMinus;
            }

            return strnatcasecmp($a['hotel']->kode, $b['hotel']->kode);
        });

        $rankMap = [];
        foreach ($ranking as $position => &$item) {
            $item['rank'] = $position + 1;
            $rankMap[$item['hotel']->id] = $position + 1;
        }
        unset($item);

        foreach ($results as &$item) {
            $item['rank'] = $rankMap[$item['hotel']->id] ?? null;
        }
        unset($item);

        $top10 = array_slice($ranking, 0, 10);
        $topHotel = $ranking[0] ?? null;

        return [
            'criteria' => $criteria,
            'total_bobot' => $totalBobot,
            'is_bobot_valid' => $isBobotValid,
            'matrix_x' => $matrixX,
            'divisors' => $divisors,
            'sum_squares' => $sumSquares,
            'matrix_r' => $matrixR,
            'matrix_y' => $matrixY,
            'ideal_positive' => $idealPositive,
            'ideal_negative' => $idealNegative,
            'results' => $results,
            'ranking' => $ranking,
            'top10' => $top10,
            'summary' => [
                'total_hotels' => $hotels->count(),
                'total_criteria' => count($criteria),
                'total_bobot' => $totalBobot,
                'is_bobot_valid' => $isBobotValid,
                'top_hotel' => $topHotel,
            ],
        ];
    }

    /**
     * Mengembalikan struktur hasil kosong saat belum ada data hotel atau kriteria.
     *
     * @param  array<int, array<string, mixed>>  $criteria
     * @return array<string, mixed>
     */
    private function emptyResult(array $criteria, float $totalBobot, bool $isBobotValid, int $totalHotels): array
    {
        return [
            'criteria' => $criteria,
            'total_bobot' => $totalBobot,
            'is_bobot_valid' => $isBobotValid,
            'matrix_x' => [],
            'divisors' => [],
            'sum_squares' => [],
            'matrix_r' => [],
            'matrix_y' => [],
            'ideal_positive' => [],
            'ideal_negative' => [],
            'results' => [],
            'ranking' => [],
            'top10' => [],
            'summary' => [
                'total_hotels' => $totalHotels,
                'total_criteria' => count($criteria),
                'total_bobot' => $totalBobot,
                'is_bobot_valid' => $isBobotValid,
                'top_hotel' => null,
            ],
        ];
    }

    /**
     * Menghasilkan saran kode alternatif berikutnya (mis. A151).
     */
    public static function suggestNextKode(): string
    {
        $maxNum = Hotel::pluck('kode')
            ->map(function (string $kode) {
                if (preg_match('/(\d+)$/', $kode, $matches)) {
                    return (int) $matches[1];
                }

                return 0;
            })
            ->max() ?? 0;

        return 'A'.($maxNum + 1);
    }

    /**
     * Memfilter hasil ranking (tanpa mengubah nomor peringkat global).
     *
     * @param  array<int, array<string, mixed>>  $ranking
     * @return Collection<int, array<string, mixed>>
     */
    public function filterRanking(array $ranking, ?string $search, ?string $lokasi): Collection
    {
        $search = trim((string) $search);
        $lokasi = trim((string) $lokasi);

        return collect($ranking)->filter(function (array $item) use ($search, $lokasi) {
            /** @var Hotel $hotel */
            $hotel = $item['hotel'];

            if ($lokasi !== '' && strcasecmp($hotel->lokasi, $lokasi) !== 0) {
                return false;
            }

            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower($hotel->kode.' '.$hotel->nama_hotel.' '.$hotel->lokasi);

                return str_contains($haystack, $needle);
            }

            return true;
        })->values();
    }
}
