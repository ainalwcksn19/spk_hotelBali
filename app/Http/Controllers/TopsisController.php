<?php

namespace App\Http\Controllers;

use App\Services\TopsisService;
use Illuminate\View\View;

class TopsisController extends Controller
{
    public function index(TopsisService $topsisService): View
    {
        $calculation = $topsisService->calculate();

        return view('topsis.index', [
            'calculation' => $calculation,
        ]);
    }
}
