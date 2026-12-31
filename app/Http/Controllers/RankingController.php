<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Services\TopsisService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RankingController extends Controller
{
    public function index(Request $request, TopsisService $topsisService): View
    {
        $search = trim((string) $request->query('search', ''));
        $lokasi = trim((string) $request->query('lokasi', ''));

        $calculation = $topsisService->calculate();
        $filteredRanking = $topsisService->filterRanking($calculation['ranking'], $search, $lokasi);

        $locations = Hotel::query()
            ->select('lokasi')
            ->distinct()
            ->orderBy('lokasi')
            ->pluck('lokasi');

        return view('ranking.index', [
            'ranking' => $filteredRanking,
            'totalAll' => count($calculation['ranking']),
            'criteria' => $calculation['criteria'],
            'totalBobot' => $calculation['total_bobot'],
            'isBobotValid' => $calculation['is_bobot_valid'],
            'locations' => $locations,
            'search' => $search,
            'lokasi' => $lokasi,
        ]);
    }

    public function export(Request $request, TopsisService $topsisService): StreamedResponse
    {
        $search = trim((string) $request->query('search', ''));
        $lokasi = trim((string) $request->query('lokasi', ''));

        $calculation = $topsisService->calculate();
        $rows = $topsisService->filterRanking($calculation['ranking'], $search, $lokasi);

        $filename = 'ranking-hotel-bali-topsis-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM agar Excel membuka karakter dengan benar.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Peringkat',
                'Kode',
                'Nama Hotel',
                'Lokasi',
                'Harga Diskon (Rp)',
                'Persentase Diskon (%)',
                'Rating Tamu',
                'Skor Lokasi',
                'D+',
                'D-',
                'Nilai Preferensi (Vi)',
            ]);

            foreach ($rows as $item) {
                /** @var Hotel $hotel */
                $hotel = $item['hotel'];

                fputcsv($handle, [
                    $item['rank'],
                    $hotel->kode,
                    $hotel->nama_hotel,
                    $hotel->lokasi,
                    number_format((float) $hotel->harga_diskon, 2, '.', ''),
                    number_format((float) $hotel->persentase_diskon, 2, '.', ''),
                    number_format((float) $hotel->rating_tamu, 1, '.', ''),
                    $hotel->skor_lokasi,
                    number_format((float) $item['d_plus'], 6, '.', ''),
                    number_format((float) $item['d_minus'], 6, '.', ''),
                    number_format((float) $item['vi'], 6, '.', ''),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
