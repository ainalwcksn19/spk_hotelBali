<?php

use App\Http\Controllers\CriteriaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HotelController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\TopsisController;
use Illuminate\Support\Facades\Route;

// 1. Dashboard
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// 2. Data Alternatif (CRUD & Manajemen Dataset Hotel via CSV)
// Route statis diletakkan di atas Route::resource agar tidak bentrok dengan /hotels/{hotel}
Route::post('/hotels/clear', [HotelController::class, 'clear'])->name('hotels.clear');
Route::post('/hotels/import', [HotelController::class, 'import'])->name('hotels.import');
Route::get('/hotels/template', [HotelController::class, 'template'])->name('hotels.template');
Route::resource('hotels', HotelController::class)->except(['show']);

// 3. Kriteria & Bobot
Route::get('/criteria', [CriteriaController::class, 'index'])->name('criteria.index');
Route::put('/criteria', [CriteriaController::class, 'update'])->name('criteria.update');
Route::post('/criteria/reset', [CriteriaController::class, 'reset'])->name('criteria.reset');

// 4. Perhitungan TOPSIS (6 Tahap Transparan)
Route::get('/topsis', [TopsisController::class, 'index'])->name('topsis.index');

// 5. Hasil Perankingan & Export CSV
Route::get('/ranking', [RankingController::class, 'index'])->name('ranking.index');
Route::get('/ranking/export', [RankingController::class, 'export'])->name('ranking.export');
