<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Services\TopsisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class HotelController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $lokasi = trim((string) $request->query('lokasi', ''));

        $query = Hotel::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_hotel', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%")
                    ->orWhere('kode', 'like', "%{$search}%");
            });
        }

        if ($lokasi !== '') {
            $query->where('lokasi', $lokasi);
        }

        // Urutkan kode secara natural (A1, A2, ..., A10, ..., A150)
        $hotels = $query
            ->orderByRaw('CAST(SUBSTRING(kode, 2) AS UNSIGNED) ASC')
            ->orderBy('kode')
            ->paginate(15)
            ->withQueryString();

        $locations = Hotel::query()
            ->select('lokasi')
            ->distinct()
            ->orderBy('lokasi')
            ->pluck('lokasi');

        $totalAll = Hotel::count();

        return view('hotels.index', [
            'hotels' => $hotels,
            'locations' => $locations,
            'search' => $search,
            'lokasi' => $lokasi,
            'totalAll' => $totalAll,
        ]);
    }

    public function create(): View
    {
        $suggestedKode = TopsisService::suggestNextKode();

        return view('hotels.create', [
            'suggestedKode' => $suggestedKode,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateHotel($request);

        Hotel::create($validated);

        return redirect()
            ->route('hotels.index')
            ->with('success', "Data alternatif {$validated['kode']} ({$validated['nama_hotel']}) berhasil ditambahkan.");
    }

    public function edit(Hotel $hotel): View
    {
        return view('hotels.edit', [
            'hotel' => $hotel,
        ]);
    }

    public function update(Request $request, Hotel $hotel): RedirectResponse
    {
        $validated = $this->validateHotel($request, $hotel);

        $hotel->update($validated);

        return redirect()
            ->route('hotels.index')
            ->with('success', "Data alternatif {$validated['kode']} ({$validated['nama_hotel']}) berhasil diperbarui.");
    }

    public function destroy(Hotel $hotel): RedirectResponse
    {
        $label = "{$hotel->kode} ({$hotel->nama_hotel})";
        $hotel->delete();

        return redirect()
            ->route('hotels.index')
            ->with('success', "Data alternatif {$label} berhasil dihapus.");
    }

    /**
     * Mengosongkan seluruh data pada tabel hotels (tidak menyentuh tabel criterias).
     */
    public function clear(): RedirectResponse
    {
        try {
            $deleted = DB::transaction(function () {
                return Hotel::query()->delete();
            });

            if ($deleted === 0) {
                return redirect()
                    ->route('hotels.index')
                    ->with('success', 'Dataset hotel sudah kosong (0 data).');
            }

            return redirect()
                ->route('hotels.index')
                ->with('success', "Berhasil mengosongkan dataset ({$deleted} data hotel dihapus). Data kriteria dan bobot tetap aman.");
        } catch (Throwable $e) {
            return redirect()
                ->route('hotels.index')
                ->with('error', 'Gagal mengosongkan dataset hotel: '.$e->getMessage());
        }
    }

    /**
     * Mengunduh file template CSV sesuai struktur kolom tabel hotels.
     */
    public function template(): StreamedResponse
    {
        $filename = 'template-dataset-hotel-bali.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM agar Excel membuka karakter & kolom dengan rapi
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'kode',
                'nama_hotel',
                'lokasi',
                'harga_diskon',
                'persentase_diskon',
                'rating_tamu',
                'skor_lokasi',
            ]);

            // 2 baris contoh data (nilai kolom kode boleh dikosongkan untuk auto-generate A1, A2, ...)
            fputcsv($handle, [
                'A1',
                'Contoh Hotel Kuta Beach',
                'Kuta, Bali',
                '850000.00',
                '35.00',
                '8.6',
                '5',
            ]);

            fputcsv($handle, [
                'A2',
                'Contoh Resort Ubud Asri',
                'Ubud, Bali',
                '620000.00',
                '40.00',
                '8.8',
                '4',
            ]);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Mengimpor dataset hotel baru dari file CSV ke tabel hotels
     * tanpa mengubah tabel criterias.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => [
                'required',
                'file',
                'max:5120',
                'extensions:csv',
                'mimetypes:text/plain,text/csv,application/csv,application/vnd.ms-excel,text/x-csv,application/x-csv',
            ],
            'mode' => ['nullable', 'in:replace,append'],
        ], [
            'file.required' => 'Pilih file dataset berformat .csv terlebih dahulu.',
            'file.file' => 'Upload harus berupa file yang valid.',
            'file.max' => 'Ukuran file CSV maksimal 5 MB.',
            'file.extensions' => 'File yang diunggah wajib berekstensi .csv.',
            'file.mimetypes' => 'Tipe file tidak valid. Pastikan file berupa CSV (text/csv, text/plain, atau application/vnd.ms-excel).',
            'mode.in' => 'Mode import tidak valid.',
        ]);

        $uploadedFile = $request->file('file');
        $mode = $request->input('mode', 'replace');
        $existingCount = Hotel::count();

        // Jika tabel kosong, tidak perlu menghapus data lama
        $effectiveMode = $existingCount === 0 ? 'append' : $mode;

        $handle = fopen($uploadedFile->getRealPath(), 'r');
        if ($handle === false) {
            return redirect()
                ->route('hotels.index')
                ->with('error', 'Gagal membaca file CSV yang diunggah.');
        }

        try {
            // Deteksi delimiter otomatis (koma ',' atau titik koma ';') dari baris header
            $firstLine = fgets($handle);
            if ($firstLine === false || trim($firstLine) === '') {
                return redirect()
                    ->route('hotels.index')
                    ->with('error', 'File CSV kosong atau tidak memiliki baris header.');
            }

            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
            rewind($handle);

            $rawHeader = fgetcsv($handle, 0, $delimiter);
            if (! is_array($rawHeader) || empty($rawHeader)) {
                return redirect()
                    ->route('hotels.index')
                    ->with('error', 'Header kolom CSV tidak dapat dibaca.');
            }

            // Bersihkan UTF-8 BOM pada kolom pertama dan normalisasi nama header
            $rawHeader[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $rawHeader[0]);
            $headers = array_map(fn ($col) => strtolower(trim((string) $col)), $rawHeader);

            $expectedHeaders = [
                'kode',
                'nama_hotel',
                'lokasi',
                'harga_diskon',
                'persentase_diskon',
                'rating_tamu',
                'skor_lokasi',
            ];

            $missingHeaders = array_values(array_diff($expectedHeaders, $headers));
            $extraHeaders = array_values(array_diff($headers, $expectedHeaders));

            if (! empty($missingHeaders) || ! empty($extraHeaders) || count($headers) !== count($expectedHeaders)) {
                $details = [];
                if (! empty($missingHeaders)) {
                    $details[] = 'kolom belum ditemukan: '.implode(', ', $missingHeaders);
                }
                if (! empty($extraHeaders)) {
                    $details[] = 'kolom tidak dikenali/berlebih: '.implode(', ', $extraHeaders);
                }
                if (empty($details)) {
                    $details[] = 'terdapat kolom duplikat atau jumlah kolom bukan 7';
                }

                return redirect()
                    ->route('hotels.index')
                    ->with(
                        'error',
                        'Header kolom CSV harus tepat 7 kolom ('
                        .implode(',', $expectedHeaders)
                        .'). Detail: '.implode('; ', $details)
                        .'. Silakan gunakan tombol Download Template CSV sebagai acuan.'
                    );
            }

            $colIndex = array_flip($headers);

            // Siapkan pelacakan kode unik (cegah duplikat dalam file & saat append)
            $usedKodes = [];
            $nextAutoNum = 1;

            if ($effectiveMode === 'append' && $existingCount > 0) {
                $existingKodes = Hotel::pluck('kode');
                $maxNum = 0;

                foreach ($existingKodes as $existingKode) {
                    $upper = strtoupper(trim((string) $existingKode));
                    $usedKodes[$upper] = 'data lama di database';

                    if (preg_match('/(\d+)$/', $upper, $matches)) {
                        $maxNum = max($maxNum, (int) $matches[1]);
                    }
                }

                $nextAutoNum = $maxNum + 1;
            }

            $now = now();
            $records = [];
            $rowErrors = [];
            $lineNumber = 1; // Baris 1 adalah header

            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $lineNumber++;

                // Lewati baris yang benar-benar kosong
                $isBlank = empty(array_filter($row, fn ($cell) => trim((string) $cell) !== ''));
                if ($isBlank) {
                    continue;
                }

                $get = function (string $column) use ($colIndex, $row): string {
                    if (! isset($colIndex[$column])) {
                        return '';
                    }

                    return trim((string) ($row[$colIndex[$column]] ?? ''));
                };

                $rawKode = strtoupper($get('kode'));
                $namaHotel = $get('nama_hotel');
                $lokasi = $get('lokasi');
                $rawHarga = $get('harga_diskon');
                $rawDiskon = $get('persentase_diskon');
                $rawRating = $get('rating_tamu');
                $rawSkor = $get('skor_lokasi');

                $lineIssues = [];

                if ($namaHotel === '') {
                    $lineIssues[] = 'nama_hotel wajib diisi';
                }

                if ($lokasi === '') {
                    $lineIssues[] = 'lokasi wajib diisi';
                }

                $harga = $this->parseCsvNumber($rawHarga, $delimiter);
                if ($harga === null || $harga < 0) {
                    $lineIssues[] = "harga_diskon harus berupa angka >= 0 (nilai: '{$rawHarga}')";
                }

                $diskon = $this->parseCsvNumber($rawDiskon, $delimiter);
                if ($diskon === null || $diskon < 0 || $diskon > 100) {
                    $lineIssues[] = "persentase_diskon harus angka 0–100 (nilai: '{$rawDiskon}')";
                }

                $rating = $this->parseCsvNumber($rawRating, $delimiter);
                if ($rating === null || $rating < 0 || $rating > 10) {
                    $lineIssues[] = "rating_tamu harus angka 0–10 (nilai: '{$rawRating}')";
                }

                $skor = $this->parseCsvNumber($rawSkor, $delimiter);
                if ($skor === null || floor($skor) !== $skor || $skor < 1 || $skor > 5) {
                    $lineIssues[] = "skor_lokasi harus bilangan bulat 1–5 (nilai: '{$rawSkor}')";
                }

                if ($rawKode !== '') {
                    if (strlen($rawKode) > 10) {
                        $lineIssues[] = "kode maksimal 10 karakter (nilai: '{$rawKode}')";
                    } elseif (isset($usedKodes[$rawKode])) {
                        $lineIssues[] = "kode '{$rawKode}' duplikat ({$usedKodes[$rawKode]})";
                    } else {
                        $kode = $rawKode;
                    }
                } else {
                    while (isset($usedKodes['A'.$nextAutoNum])) {
                        $nextAutoNum++;
                    }
                    $kode = 'A'.$nextAutoNum;
                    $nextAutoNum++;
                }

                if (! empty($lineIssues)) {
                    $rowErrors[] = "Baris {$lineNumber}: ".implode('; ', $lineIssues);
                    continue;
                }

                $usedKodes[$kode] = "baris {$lineNumber}";

                $records[] = [
                    'kode' => $kode,
                    'nama_hotel' => $namaHotel,
                    'lokasi' => $lokasi,
                    'harga_diskon' => $harga,
                    'persentase_diskon' => $diskon,
                    'rating_tamu' => $rating,
                    'jarak_km' => null,
                    'skor_lokasi' => (int) $skor,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        } finally {
            fclose($handle);
        }

        if (! empty($rowErrors)) {
            $preview = array_slice($rowErrors, 0, 8);
            $extraCount = count($rowErrors) - count($preview);
            $message = 'Import dibatalkan karena ditemukan error pada isi CSV: '.implode(' | ', $preview);
            if ($extraCount > 0) {
                $message .= " | ...dan {$extraCount} baris bermasalah lainnya.";
            }

            return redirect()
                ->route('hotels.index')
                ->with('error', $message);
        }

        if (empty($records)) {
            return redirect()
                ->route('hotels.index')
                ->with('error', 'Import dibatalkan: tidak ada baris data hotel yang valid di dalam file CSV.');
        }

        try {
            DB::transaction(function () use ($effectiveMode, $records) {
                if ($effectiveMode === 'replace') {
                    Hotel::query()->delete();
                }

                foreach (array_chunk($records, 100) as $chunk) {
                    Hotel::insert($chunk);
                }
            });

            $count = count($records);
            $modeLabel = $effectiveMode === 'replace'
                ? 'mengganti dataset lama'
                : 'menambahkan ke dataset yang ada';

            return redirect()
                ->route('hotels.index')
                ->with('success', "Berhasil mengimpor {$count} data hotel dari file CSV ({$modeLabel}). Perhitungan TOPSIS dan perankingan otomatis diperbarui.");
        } catch (Throwable $e) {
            return redirect()
                ->route('hotels.index')
                ->with('error', 'Gagal menyimpan dataset ke database (transaksi dibatalkan): '.$e->getMessage());
        }
    }

    /**
     * Mengonversi string angka dari CSV menjadi float (null jika tidak valid).
     */
    private function parseCsvNumber(string $raw, string $delimiter): ?float
    {
        $clean = trim($raw);
        if ($clean === '') {
            return null;
        }

        if (is_numeric($clean)) {
            return (float) $clean;
        }

        // Dukungan koma desimal untuk file CSV ber-delimiter titik koma (Excel Indonesia)
        if ($delimiter === ';' && preg_match('/^-?\d+,\d+$/', $clean)) {
            $converted = str_replace(',', '.', $clean);
            if (is_numeric($converted)) {
                return (float) $converted;
            }
        }

        return null;
    }

    /**
     * Validasi input data hotel.
     *
     * @return array<string, mixed>
     */
    private function validateHotel(Request $request, ?Hotel $hotel = null): array
    {
        $uniqueKode = Rule::unique('hotels', 'kode');
        if ($hotel !== null) {
            $uniqueKode->ignore($hotel->id);
        }

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:10', $uniqueKode],
            'nama_hotel' => ['required', 'string', 'max:255'],
            'lokasi' => ['required', 'string', 'max:255'],
            'harga_diskon' => ['required', 'numeric', 'min:0'],
            'persentase_diskon' => ['required', 'numeric', 'between:0,100'],
            'rating_tamu' => ['required', 'numeric', 'between:0,10'],
            'skor_lokasi' => ['required', 'integer', 'between:1,5'],
        ], [
            'kode.required' => 'Kode alternatif wajib diisi.',
            'kode.unique' => 'Kode alternatif sudah digunakan.',
            'nama_hotel.required' => 'Nama hotel wajib diisi.',
            'lokasi.required' => 'Lokasi hotel wajib diisi.',
            'harga_diskon.required' => 'Harga diskon wajib diisi.',
            'harga_diskon.numeric' => 'Harga diskon harus berupa angka.',
            'persentase_diskon.between' => 'Persentase diskon harus antara 0% sampai 100%.',
            'rating_tamu.between' => 'Rating tamu harus antara 0 sampai 10.',
            'skor_lokasi.between' => 'Skor lokasi harus berupa bilangan bulat 1 sampai 5.',
        ]);

        $validated['kode'] = strtoupper(trim($validated['kode']));

        return $validated;
    }
}
