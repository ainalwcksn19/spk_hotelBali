@extends('layouts.app')

@section('title', 'Perhitungan TOPSIS')
@section('page-title', 'Perhitungan Metode TOPSIS')
@section('page-subtitle', 'Seluruh 6 tahapan perhitungan otomatis mengikuti data hotel & bobot kriteria terbaru')

@section('content')
    @php
        $criteria = $calculation['criteria'];
        $divisors = $calculation['divisors'];
        $sumSquares = $calculation['sum_squares'];
        $matrixX = $calculation['matrix_x'];
        $matrixR = $calculation['matrix_r'];
        $matrixY = $calculation['matrix_y'];
        $idealPositive = $calculation['ideal_positive'];
        $idealNegative = $calculation['ideal_negative'];
        $results = $calculation['results'];
        $totalBobot = (float) $calculation['total_bobot'];
        $isBobotValid = (bool) $calculation['is_bobot_valid'];
    @endphp

    @if (!$isBobotValid)
        <div class="alert alert-warning d-flex align-items-center justify-content-between gap-2 mb-3">
            <div>
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                Total bobot kriteria saat ini <strong>{{ number_format($totalBobot, 2, '.', '') }}%</strong> (belum tepat 100%). Perhitungan tetap ditampilkan menggunakan nilai <code>w = bobot / 100</code>.
            </div>
            <a href="{{ route('criteria.index') }}" class="btn btn-warning btn-sm fw-semibold">Perbaiki Bobot</a>
        </div>
    @endif

    @if (empty($criteria))
        <div class="card">
            <div class="card-body text-center text-muted py-5">
                <i class="bi bi-exclamation-circle fs-2 d-block mb-2 text-warning"></i>
                <h2 class="h6 fw-bold text-dark mb-1">Data kriteria belum tersedia.</h2>
                <p class="small mb-3">Pastikan kriteria C1&ndash;C4 sudah terisi di halaman Kriteria &amp; Bobot.</p>
                <a href="{{ route('criteria.index') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-sliders2-vertical me-1"></i> Buka Kriteria &amp; Bobot
                </a>
            </div>
        </div>
    @elseif (empty($matrixX))
        <div class="card">
            <div class="card-body text-center text-muted py-5">
                <i class="bi bi-database-x fs-1 d-block mb-2 text-secondary"></i>
                <h2 class="h6 fw-bold text-dark mb-1">Belum ada data alternatif untuk dihitung.</h2>
                <p class="small mb-3">
                    Unggah file dataset baru berformat <code>.csv</code> di halaman Data Alternatif untuk menjalankan perhitungan TOPSIS.
                </p>
                <div class="d-inline-flex flex-wrap justify-content-center gap-2">
                    <a href="{{ route('hotels.index', ['upload' => 1]) }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-cloud-upload me-1"></i> Unggah Dataset (.csv)
                    </a>
                    <a href="{{ route('hotels.template') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-download me-1"></i> Download Template CSV
                    </a>
                    <a href="{{ route('hotels.index') }}" class="btn btn-outline-dark btn-sm">
                        <i class="bi bi-building me-1"></i> Data Alternatif
                    </a>
                </div>
            </div>
        </div>
    @else
        <!-- Ringkasan Bobot Aktif & Filter Pencarian Cepat -->
        <div class="card mb-3">
            <div class="card-body py-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex flex-wrap align-items-center gap-2 small">
                    <span class="fw-semibold text-dark me-1">Bobot Aktif:</span>
                    @foreach ($criteria as $c)
                        <span class="badge {{ $c['tipe'] === 'cost' ? 'badge-cost' : 'badge-benefit' }} num">
                            {{ $c['kode'] }}: {{ number_format($c['bobot'], 2, '.', '') }}% (w={{ number_format($c['w'], 2, '.', '') }})
                        </span>
                    @endforeach
                </div>

                <div class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 240px;">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="topsisQuickFilter" class="form-control" placeholder="Filter kode / nama hotel...">
                    </div>
                    <a href="{{ route('ranking.index') }}" class="btn btn-primary btn-sm text-nowrap">
                        <i class="bi bi-trophy me-1"></i> Hasil Ranking
                    </a>
                </div>
            </div>
        </div>

        <!-- Card 6 Tab Tahapan TOPSIS -->
        <div class="card">
            <div class="card-header pb-0 border-bottom-0">
                <ul class="nav nav-tabs card-header-tabs flex-nowrap overflow-auto" id="topsisTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active text-nowrap" id="tab-x-btn" data-bs-toggle="tab" data-bs-target="#tab-x" type="button" role="tab">
                            1. Matriks X
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link text-nowrap" id="tab-r-btn" data-bs-toggle="tab" data-bs-target="#tab-r" type="button" role="tab">
                            2. Normalisasi R
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link text-nowrap" id="tab-y-btn" data-bs-toggle="tab" data-bs-target="#tab-y" type="button" role="tab">
                            3. Terbobot Y
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link text-nowrap" id="tab-ideal-btn" data-bs-toggle="tab" data-bs-target="#tab-ideal" type="button" role="tab">
                            4. Solusi Ideal (A+ / A&minus;)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link text-nowrap" id="tab-distance-btn" data-bs-toggle="tab" data-bs-target="#tab-distance" type="button" role="tab">
                            5. Jarak (D+ / D&minus;)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link text-nowrap" id="tab-vi-btn" data-bs-toggle="tab" data-bs-target="#tab-vi" type="button" role="tab">
                            6. Preferensi (V<sub>i</sub>)
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content border-top" id="topsisTabsContent">
                <!-- TAB 1: Matriks Keputusan (X) -->
                <div class="tab-pane fade show active" id="tab-x" role="tabpanel" aria-labelledby="tab-x-btn">
                    <div class="p-3 bg-light border-bottom small text-muted">
                        <strong class="text-dark">Tahap 1 &mdash; Matriks Keputusan (X):</strong>
                        Nilai mentah setiap alternatif hotel (A<sub>1</sub>&ndash;A<sub>{{ count($matrixX) }}</sub>) terhadap masing-masing kriteria (C<sub>1</sub>&ndash;C<sub>{{ count($criteria) }}</sub>) sebelum dinormalisasi.
                    </div>
                    <div class="table-responsive topsis-scroll">
                        <table class="table table-sm table-hover table-striped align-middle mb-0 topsis-filter-table">
                            <thead>
                                <tr>
                                    <th style="width: 70px;">Kode</th>
                                    <th>Nama Hotel</th>
                                    @foreach ($criteria as $c)
                                        <th class="text-end">
                                            {{ $c['kode'] }}: {{ $c['nama'] }}
                                            <div>
                                                <span class="badge {{ $c['tipe'] === 'cost' ? 'badge-cost' : 'badge-benefit' }} fw-normal" style="font-size: 0.65rem;">
                                                    {{ ucfirst($c['tipe']) }}
                                                </span>
                                            </div>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($matrixX as $row)
                                    @php $h = $row['hotel']; @endphp
                                    <tr data-search="{{ strtolower($h->kode.' '.$h->nama_hotel) }}">
                                        <td class="fw-semibold num">{{ $h->kode }}</td>
                                        <td>{{ $h->nama_hotel }}</td>
                                        @foreach ($criteria as $c)
                                            @php
                                                $val = $row['values'][$c['kode']] ?? 0;
                                                $formatted = match ($c['kode']) {
                                                    'C1', 'C2' => number_format($val, 2, '.', ''),
                                                    'C3' => number_format($val, 1, '.', ''),
                                                    'C4' => (string) (int) $val,
                                                    default => number_format($val, 4, '.', ''),
                                                };
                                            @endphp
                                            <td class="text-end num">{{ $formatted }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 2: Normalisasi (R) & Pembagi -->
                <div class="tab-pane fade" id="tab-r" role="tabpanel" aria-labelledby="tab-r-btn">
                    <div class="p-3 bg-light border-bottom">
                        <div class="small text-muted mb-2">
                            <strong class="text-dark">Tahap 2 &mdash; Matriks Normalisasi (R):</strong>
                            Setiap elemen dibagi dengan akar jumlah kuadrat kolomnya:
                            <code>r<sub>ij</sub> = x<sub>ij</sub> / &radic;(&Sigma; x<sub>ij</sub>&sup2;)</code>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered bg-white mb-0">
                                <thead>
                                    <tr>
                                        <th>Parameter Pembagi</th>
                                        @foreach ($criteria as $c)
                                            <th class="text-end">{{ $c['kode'] }} ({{ $c['nama'] }})</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="small fw-semibold">&Sigma; x<sub>ij</sub>&sup2;</td>
                                        @foreach ($criteria as $c)
                                            <td class="text-end num small">{{ number_format($sumSquares[$c['kode']] ?? 0, 4, '.', '') }}</td>
                                        @endforeach
                                    </tr>
                                    <tr class="table-info">
                                        <td class="small fw-bold">Pembagi = &radic;(&Sigma; x<sub>ij</sub>&sup2;)</td>
                                        @foreach ($criteria as $c)
                                            <td class="text-end num fw-bold">{{ number_format($divisors[$c['kode']] ?? 0, 6, '.', '') }}</td>
                                        @endforeach
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="table-responsive topsis-scroll">
                        <table class="table table-sm table-hover table-striped align-middle mb-0 topsis-filter-table">
                            <thead>
                                <tr>
                                    <th style="width: 70px;">Kode</th>
                                    <th>Nama Hotel</th>
                                    @foreach ($criteria as $c)
                                        <th class="text-end">R ({{ $c['kode'] }})</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($matrixR as $row)
                                    @php $h = $row['hotel']; @endphp
                                    <tr data-search="{{ strtolower($h->kode.' '.$h->nama_hotel) }}">
                                        <td class="fw-semibold num">{{ $h->kode }}</td>
                                        <td>{{ $h->nama_hotel }}</td>
                                        @foreach ($criteria as $c)
                                            <td class="text-end num">{{ number_format($row['values'][$c['kode']] ?? 0, 6, '.', '') }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 3: Matriks Ternormalisasi Terbobot (Y) -->
                <div class="tab-pane fade" id="tab-y" role="tabpanel" aria-labelledby="tab-y-btn">
                    <div class="p-3 bg-light border-bottom">
                        <div class="small text-muted mb-2">
                            <strong class="text-dark">Tahap 3 &mdash; Matriks Ternormalisasi Terbobot (Y):</strong>
                            <code>y<sub>ij</sub> = r<sub>ij</sub> &times; w<sub>j</sub></code>, dengan <code>w<sub>j</sub> = bobot<sub>j</sub> / 100</code>.
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered bg-white mb-0">
                                <thead>
                                    <tr>
                                        <th>Bobot Kriteria</th>
                                        @foreach ($criteria as $c)
                                            <th class="text-end">{{ $c['kode'] }} ({{ ucfirst($c['tipe']) }})</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="small fw-semibold">Persentase (%)</td>
                                        @foreach ($criteria as $c)
                                            <td class="text-end num">{{ number_format($c['bobot'], 2, '.', '') }}%</td>
                                        @endforeach
                                    </tr>
                                    <tr class="table-primary">
                                        <td class="small fw-bold">Bobot Desimal (w<sub>j</sub>)</td>
                                        @foreach ($criteria as $c)
                                            <td class="text-end num fw-bold">{{ number_format($c['w'], 4, '.', '') }}</td>
                                        @endforeach
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="table-responsive topsis-scroll">
                        <table class="table table-sm table-hover table-striped align-middle mb-0 topsis-filter-table">
                            <thead>
                                <tr>
                                    <th style="width: 70px;">Kode</th>
                                    <th>Nama Hotel</th>
                                    @foreach ($criteria as $c)
                                        <th class="text-end">Y ({{ $c['kode'] }})</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($matrixY as $row)
                                    @php $h = $row['hotel']; @endphp
                                    <tr data-search="{{ strtolower($h->kode.' '.$h->nama_hotel) }}">
                                        <td class="fw-semibold num">{{ $h->kode }}</td>
                                        <td>{{ $h->nama_hotel }}</td>
                                        @foreach ($criteria as $c)
                                            <td class="text-end num">{{ number_format($row['values'][$c['kode']] ?? 0, 6, '.', '') }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 4: Solusi Ideal Positif (A+) & Negatif (A-) -->
                <div class="tab-pane fade" id="tab-ideal" role="tabpanel" aria-labelledby="tab-ideal-btn">
                    <div class="p-3 bg-light border-bottom small text-muted">
                        <strong class="text-dark">Tahap 4 &mdash; Solusi Ideal Positif (A<sup>+</sup>) dan Negatif (A<sup>&minus;</sup>):</strong>
                        Kriteria <strong>Benefit</strong>: A<sup>+</sup> = <code>MAX(Y)</code>, A<sup>&minus;</sup> = <code>MIN(Y)</code>.
                        Kriteria <strong>Cost</strong>: A<sup>+</sup> = <code>MIN(Y)</code>, A<sup>&minus;</sup> = <code>MAX(Y)</code>.
                    </div>
                    <div class="p-3">
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 80px;">Kode</th>
                                        <th>Nama Kriteria</th>
                                        <th class="text-center" style="width: 110px;">Atribut</th>
                                        <th class="text-center" style="width: 100px;">Aturan A<sup>+</sup></th>
                                        <th class="text-end text-success">Solusi Ideal Positif (A<sup>+</sup>)</th>
                                        <th class="text-center" style="width: 100px;">Aturan A<sup>&minus;</sup></th>
                                        <th class="text-end text-danger">Solusi Ideal Negatif (A<sup>&minus;</sup>)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($criteria as $c)
                                        @php $isCost = $c['tipe'] === 'cost'; @endphp
                                        <tr>
                                            <td><span class="badge bg-dark num">{{ $c['kode'] }}</span></td>
                                            <td class="fw-semibold">{{ $c['nama'] }}</td>
                                            <td class="text-center">
                                                <span class="badge {{ $isCost ? 'badge-cost' : 'badge-benefit' }}">
                                                    {{ ucfirst($c['tipe']) }}
                                                </span>
                                            </td>
                                            <td class="text-center"><code>{{ $isCost ? 'MIN' : 'MAX' }}</code></td>
                                            <td class="text-end num fw-bold text-success bg-success bg-opacity-10">
                                                {{ number_format($idealPositive[$c['kode']] ?? 0, 6, '.', '') }}
                                            </td>
                                            <td class="text-center"><code>{{ $isCost ? 'MAX' : 'MIN' }}</code></td>
                                            <td class="text-end num fw-bold text-danger bg-danger bg-opacity-10">
                                                {{ number_format($idealNegative[$c['kode']] ?? 0, 6, '.', '') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- TAB 5: Jarak Euclidean (D+ dan D-) -->
                <div class="tab-pane fade" id="tab-distance" role="tabpanel" aria-labelledby="tab-distance-btn">
                    <div class="p-3 bg-light border-bottom small text-muted">
                        <strong class="text-dark">Tahap 5 &mdash; Jarak Euclidean terhadap Solusi Ideal:</strong>
                        <code>D<sub>i</sub><sup>+</sup> = &radic;&Sigma;(y<sub>ij</sub> &minus; A<sub>j</sub><sup>+</sup>)&sup2;</code>
                        &nbsp;|&nbsp;
                        <code>D<sub>i</sub><sup>&minus;</sup> = &radic;&Sigma;(y<sub>ij</sub> &minus; A<sub>j</sub><sup>&minus;</sup>)&sup2;</code>
                    </div>
                    <div class="table-responsive topsis-scroll">
                        <table class="table table-sm table-hover table-striped align-middle mb-0 topsis-filter-table">
                            <thead>
                                <tr>
                                    <th style="width: 70px;">Kode</th>
                                    <th>Nama Hotel</th>
                                    <th>Lokasi</th>
                                    <th class="text-end">D<sup>+</sup> (Jarak ke A<sup>+</sup>)</th>
                                    <th class="text-end">D<sup>&minus;</sup> (Jarak ke A<sup>&minus;</sup>)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($results as $row)
                                    @php $h = $row['hotel']; @endphp
                                    <tr data-search="{{ strtolower($h->kode.' '.$h->nama_hotel) }}">
                                        <td class="fw-semibold num">{{ $h->kode }}</td>
                                        <td>{{ $h->nama_hotel }}</td>
                                        <td class="text-muted small">{{ $h->lokasi }}</td>
                                        <td class="text-end num text-danger">{{ number_format($row['d_plus'], 6, '.', '') }}</td>
                                        <td class="text-end num text-success">{{ number_format($row['d_minus'], 6, '.', '') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 6: Nilai Preferensi (Vi) -->
                <div class="tab-pane fade" id="tab-vi" role="tabpanel" aria-labelledby="tab-vi-btn">
                    <div class="p-3 bg-light border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="small text-muted">
                            <strong class="text-dark">Tahap 6 &mdash; Nilai Preferensi Kedekatan Relatif (V<sub>i</sub>):</strong>
                            <code>V<sub>i</sub> = D<sub>i</sub><sup>&minus;</sup> / (D<sub>i</sub><sup>+</sup> + D<sub>i</sub><sup>&minus;</sup>)</code>
                            (semakin mendekati 1, semakin baik)
                        </div>
                        <a href="{{ route('ranking.index') }}" class="btn btn-sm btn-outline-primary">
                            Lihat Urutan Peringkat #1&ndash;#{{ count($results) }} &rarr;
                        </a>
                    </div>
                    <div class="table-responsive topsis-scroll">
                        <table class="table table-sm table-hover table-striped align-middle mb-0 topsis-filter-table">
                            <thead>
                                <tr>
                                    <th style="width: 70px;">Kode</th>
                                    <th>Nama Hotel</th>
                                    <th class="text-end">D<sup>+</sup></th>
                                    <th class="text-end">D<sup>&minus;</sup></th>
                                    <th class="text-end">D<sup>+</sup> + D<sup>&minus;</sup></th>
                                    <th class="text-end">Nilai V<sub>i</sub></th>
                                    <th class="text-center" style="width: 90px;">Peringkat</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($results as $row)
                                    @php $h = $row['hotel']; @endphp
                                    <tr data-search="{{ strtolower($h->kode.' '.$h->nama_hotel) }}" class="{{ $row['rank'] <= 5 ? 'table-info' : '' }}">
                                        <td class="fw-semibold num">{{ $h->kode }}</td>
                                        <td>{{ $h->nama_hotel }}</td>
                                        <td class="text-end num">{{ number_format($row['d_plus'], 6, '.', '') }}</td>
                                        <td class="text-end num">{{ number_format($row['d_minus'], 6, '.', '') }}</td>
                                        <td class="text-end num text-muted">{{ number_format($row['denominator'], 6, '.', '') }}</td>
                                        <td class="text-end num fw-bold text-primary">{{ number_format($row['vi'], 6, '.', '') }}</td>
                                        <td class="text-center">
                                            <span class="badge {{ $row['rank'] === 1 ? 'bg-warning text-dark' : ($row['rank'] <= 5 ? 'bg-primary' : 'bg-light text-dark border') }}">
                                                #{{ $row['rank'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const filterInput = document.getElementById('topsisQuickFilter');
        if (!filterInput) return;

        filterInput.addEventListener('input', function () {
            const term = filterInput.value.trim().toLowerCase();
            const tables = document.querySelectorAll('.topsis-filter-table tbody');

            tables.forEach(function (tbody) {
                const rows = tbody.querySelectorAll('tr');
                rows.forEach(function (row) {
                    const text = row.dataset.search || '';
                    row.style.display = (term === '' || text.includes(term)) ? '' : 'none';
                });
            });
        });
    });
</script>
@endpush
