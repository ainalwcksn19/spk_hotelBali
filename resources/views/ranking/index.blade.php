@extends('layouts.app')

@section('title', 'Hasil Perankingan')
@section('page-title', 'Hasil Perankingan Hotel')
@section('page-subtitle', 'Urutan peringkat alternatif hotel dari nilai preferensi Vi tertinggi ke terendah')

@section('content')
    <!-- Header Khusus Saat Cetak / Print -->
    <div class="print-only mb-3 pb-2 border-bottom">
        <h2 class="h4 fw-bold mb-1">Laporan Hasil Perankingan SPK Hotel Bali (Metode TOPSIS)</h2>
        <div class="small text-muted mb-1">
            Dicetak pada: {{ now()->translatedFormat('d F Y H:i') }} &middot; Total Data Ditampilkan: {{ $ranking->count() }} dari {{ $totalAll }} hotel
        </div>
        <div class="small">
            <strong>Bobot Kriteria:</strong>
            @foreach ($criteria as $c)
                {{ $c['kode'] }} ({{ $c['nama'] }}) = {{ number_format($c['bobot'], 2, '.', '') }}%{{ !$loop->last ? ' | ' : '' }}
            @endforeach
        </div>
    </div>

    @if (!$isBobotValid)
        <div class="alert alert-warning d-flex align-items-center justify-content-between gap-2 mb-3 no-print">
            <div>
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                Total bobot kriteria saat ini <strong>{{ number_format($totalBobot, 2, '.', '') }}%</strong> (belum tepat 100%).
            </div>
            <a href="{{ route('criteria.index') }}" class="btn btn-warning btn-sm fw-semibold">Atur Bobot</a>
        </div>
    @endif

    @if ($totalAll === 0)
        <div class="card no-print">
            <div class="card-body text-center text-muted py-5">
                <i class="bi bi-database-x fs-1 d-block mb-2 text-secondary"></i>
                <h2 class="h6 fw-bold text-dark mb-1">Belum ada data alternatif untuk dihitung.</h2>
                <p class="small mb-3">
                    Perankingan TOPSIS memerlukan minimal 1 data hotel. Unggah file dataset baru berformat <code>.csv</code> di halaman Data Alternatif.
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
    <!-- Toolbar Pencarian, Filter Lokasi, Export CSV & Print -->
    <div class="card mb-3 no-print">
        <div class="card-body">
            <form method="GET" action="{{ route('ranking.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label for="search" class="form-label small fw-semibold text-muted mb-1">Pencarian</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text"
                               id="search"
                               name="search"
                               value="{{ $search }}"
                               class="form-control"
                               placeholder="Cari kode, nama hotel, atau lokasi...">
                    </div>
                </div>

                <div class="col-12 col-md-3">
                    <label for="lokasi" class="form-label small fw-semibold text-muted mb-1">Filter Lokasi</label>
                    <select id="lokasi" name="lokasi" class="form-select">
                        <option value="">-- Semua Lokasi --</option>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc }}" {{ $lokasi === $loc ? 'selected' : '' }}>
                                {{ $loc }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                    @if ($search !== '' || $lokasi !== '')
                        <a href="{{ route('ranking.index') }}" class="btn btn-outline-secondary" title="Reset filter">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>

                <div class="col-12 col-md-3 d-flex justify-content-md-end gap-2">
                    <a href="{{ route('ranking.export', array_filter(['search' => $search, 'lokasi' => $lokasi])) }}"
                       class="btn btn-success flex-grow-1 flex-md-grow-0 text-nowrap">
                        <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
                    </a>
                    <button type="button" onclick="window.print()" class="btn btn-outline-dark flex-grow-1 flex-md-grow-0 text-nowrap">
                        <i class="bi bi-printer me-1"></i> Cetak / Print
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Hasil Perankingan -->
    <div class="card">
        <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between gap-2 no-print">
            <div>
                <h2 class="h6 fw-bold mb-0">Tabel Peringkat Alternatif Hotel</h2>
                <small class="text-muted">
                    Menampilkan <strong>{{ $ranking->count() }}</strong> dari <strong>{{ $totalAll }}</strong> hotel
                    @if ($search !== '' || $lokasi !== '')
                        (nomor peringkat tetap mengacu ke urutan global #1&ndash;#{{ $totalAll }})
                    @endif
                </small>
            </div>
            <div class="d-flex align-items-center gap-2 small">
                <span class="badge bg-warning text-dark"><i class="bi bi-trophy-fill me-1"></i> #1 Terbaik</span>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">Top 5 Highlight</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 90px;">Peringkat</th>
                        <th style="width: 75px;">Kode</th>
                        <th>Nama Hotel</th>
                        <th>Lokasi</th>
                        <th class="text-end">Harga Diskon</th>
                        <th class="text-end">Diskon</th>
                        <th class="text-center">Rating</th>
                        <th class="text-center">Skor Lokasi</th>
                        <th class="text-end">D<sup>+</sup></th>
                        <th class="text-end">D<sup>&minus;</sup></th>
                        <th class="text-end">Nilai V<sub>i</sub></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ranking as $item)
                        @php
                            $h = $item['hotel'];
                            $rank = $item['rank'];
                            $isTop1 = $rank === 1;
                            $isTop5 = $rank <= 5;
                        @endphp
                        <tr class="{{ $isTop1 ? 'table-warning rank-top5' : ($isTop5 ? 'table-info bg-opacity-25 rank-top5' : '') }}">
                            <td class="text-center">
                                @if ($isTop1)
                                    <span class="badge bg-warning text-dark px-2 py-1 fw-bold">
                                        <i class="bi bi-trophy-fill me-1"></i>#1
                                    </span>
                                @elseif ($isTop5)
                                    <span class="badge bg-primary px-2 py-1 fw-semibold">
                                        <i class="bi bi-award-fill me-1"></i>#{{ $rank }}
                                    </span>
                                @else
                                    <span class="badge bg-light text-dark border num">#{{ $rank }}</span>
                                @endif
                            </td>
                            <td><span class="fw-semibold num">{{ $h->kode }}</span></td>
                            <td class="{{ $isTop5 ? 'fw-bold text-dark' : 'fw-medium text-dark' }}">{{ $h->nama_hotel }}</td>
                            <td class="text-muted small">{{ $h->lokasi }}</td>
                            <td class="text-end num">Rp {{ number_format((float) $h->harga_diskon, 0, ',', '.') }}</td>
                            <td class="text-end num">{{ number_format((float) $h->persentase_diskon, 2, '.', '') }}%</td>
                            <td class="text-center num">{{ number_format((float) $h->rating_tamu, 1, '.', '') }}</td>
                            <td class="text-center">{{ $h->skor_lokasi }}/5</td>
                            <td class="text-end num text-muted small">{{ number_format((float) $item['d_plus'], 6, '.', '') }}</td>
                            <td class="text-end num text-muted small">{{ number_format((float) $item['d_minus'], 6, '.', '') }}</td>
                            <td class="text-end num fw-bold {{ $isTop5 ? 'text-primary' : 'text-dark' }}">
                                {{ number_format((float) $item['vi'], 6, '.', '') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Tidak ada data hotel yang cocok dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
@endsection
