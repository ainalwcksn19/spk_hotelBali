<?php

namespace App\Http\Controllers;

use App\Services\TopsisService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(TopsisService $topsisService): View
    {
        $calculation = $topsisService->calculate();
        $top10 = $calculation['top10'];

        $chartLabels = array_map(
            fn (array $item) => $item['hotel']->kode.' - '.$item['hotel']->nama_hotel,
            $top10
        );

        $chartShortLabels = array_map(
            fn (array $item) => $item['hotel']->kode,
            $top10
        );

        $chartValues = array_map(
            fn (array $item) => round((float) $item['vi'], 6),
            $top10
        );

        return view('dashboard', [
            'summary' => $calculation['summary'],
            'criteria' => $calculation['criteria'],
            'top10' => $top10,
            'top5' => array_slice($top10, 0, 5),
            'chartLabels' => $chartLabels,
            'chartShortLabels' => $chartShortLabels,
            'chartValues' => $chartValues,
        ]);
    }
}
