<?php

namespace App\Http\Controllers;

use App\Models\Criteria;
use App\Services\TopsisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CriteriaController extends Controller
{
    public function index(): View
    {
        $criterias = Criteria::all()
            ->sort(fn (Criteria $a, Criteria $b) => strnatcasecmp($a->kode, $b->kode))
            ->values();

        $totalBobot = (float) $criterias->sum(fn (Criteria $c) => (float) $c->bobot);

        return view('criteria.index', [
            'criterias' => $criterias,
            'totalBobot' => $totalBobot,
            'defaultWeights' => TopsisService::DEFAULT_WEIGHTS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $criterias = Criteria::all()
            ->sort(fn (Criteria $a, Criteria $b) => strnatcasecmp($a->kode, $b->kode))
            ->values();

        $validated = $request->validate([
            'bobot' => ['required', 'array'],
            'bobot.*' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'bobot.required' => 'Data bobot kriteria wajib diisi.',
            'bobot.*.required' => 'Setiap bobot kriteria wajib diisi.',
            'bobot.*.numeric' => 'Bobot kriteria harus berupa angka.',
            'bobot.*.min' => 'Bobot kriteria tidak boleh kurang dari 0%.',
            'bobot.*.max' => 'Bobot kriteria tidak boleh lebih dari 100%.',
        ]);

        // Pastikan seluruh kriteria C1-C4 memiliki input bobot
        $totalBobot = 0.0;
        $updates = [];

        foreach ($criterias as $criteria) {
            if (! array_key_exists($criteria->id, $validated['bobot'])) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->with('error', "Bobot untuk kriteria {$criteria->kode} belum diisi.");
            }

            $value = round((float) $validated['bobot'][$criteria->id], 2);
            $updates[$criteria->id] = $value;
            $totalBobot += $value;
        }

        $totalBobot = round($totalBobot, 2);

        if (abs($totalBobot - 100.00) > 0.001) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Gagal menyimpan: total bobot harus tepat 100%. Total saat ini adalah '.number_format($totalBobot, 2, '.', '').'%. Gunakan tombol Normalisasi Otomatis jika ingin menyesuaikan proporsi secara otomatis.'
                );
        }

        DB::transaction(function () use ($updates) {
            foreach ($updates as $id => $bobot) {
                Criteria::whereKey($id)->update(['bobot' => $bobot]);
            }
        });

        return redirect()
            ->route('criteria.index')
            ->with('success', 'Bobot kriteria berhasil diperbarui (Total = 100.00%). Perhitungan TOPSIS dan perankingan otomatis diperbarui.');
    }

    public function reset(): RedirectResponse
    {
        DB::transaction(function () {
            foreach (TopsisService::DEFAULT_WEIGHTS as $kode => $bobot) {
                Criteria::where('kode', $kode)->update(['bobot' => $bobot]);
            }
        });

        return redirect()
            ->route('criteria.index')
            ->with('success', 'Bobot kriteria berhasil dikembalikan ke bobot rujukan default (40% / 20% / 30% / 10%).');
    }
}
