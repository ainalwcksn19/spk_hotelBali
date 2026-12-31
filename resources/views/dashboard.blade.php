@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Ringkasan Sistem Pendukung Keputusan Pemilihan Hotel Terbaik di Bali (Metode TOPSIS)')

@section('content')
    @php
        $topHotel = $summary['top_hotel'];
        $totalBobot = (float) $summary['total_bobot'];
        $isBobotValid = (bool) $summary['is_bobot_valid'];
    @endphp

    @if (!$isBobotValid)
        <div class="alert alert-warning d-flex align-items-center justify-content-between gap-2 mb-4" role="alert">
            <div>
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                <strong>Perhatian:</strong> Total bobot kriteria saat ini adalah <strong>{{ number_format($totalBobot, 2, '.', '') }}%</strong> (seharusnya tepat 100%).
            </div>
            <a href="{{ route('criteria.index') }}" class="btn btn-warning btn-sm fw-semibold">Atur Bobot</a>
        </div>
    @endif

    <!-- 4 Kartu Ringkasan -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <div class="text-muted small fw-medium mb-1">Total Alternatif</div>
                        <div class="fs-3 fw-bold text-dark lh-1">{{ $summary['total_hotels'] }}</div>
                        <div class="small text-muted mt-1">Hotel di Bali</div>
                    </div>
                    <span class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-building"></i>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <div class="text-muted small fw-medium mb-1">Total Kriteria</div>
                        <div class="fs-3 fw-bold text-dark lh-1">{{ $summary['total_criteria'] }}</div>
                        <div class="small text-muted mt-1">1 Cost &middot; 3 Benefit</div>
                    </div>
                    <span class="stat-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-sliders2-vertical"></i>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <div class="text-muted small fw-medium mb-1">Status Total Bobot</div>
                        <div class="fs-3 fw-bold lh-1 {{ $isBobotValid ? 'text-success' : 'text-danger' }}">
                            {{ fmod($totalBobot, 1) == 0 ? number_format($totalBobot, 0) : number_format($totalBobot, 2, '.', '') }}%
                        </div>
                        <div class="small mt-1 {{ $isBobotValid ? 'text-success' : 'text-danger' }}">
                            @if ($isBobotValid)
                                <i class="bi bi-check-circle-fill"></i> Valid (Tepat 100%)
                            @else
                                <i class="bi bi-x-circle-fill"></i> Belum 100%
                            @endif
                        </div>
                    </div>
                    <span class="stat-icon {{ $isBobotValid ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger' }}">
                        <i class="bi bi-pie-chart-fill"></i>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card h-100 border-warning border-opacity-50">
                <div class="card-body d-flex align-items-start justify-content-between gap-2">
                    <div class="min-w-0">
                        <div class="text-muted small fw-medium mb-1">Peringkat #1 Saat Ini</div>
                        @if ($topHotel)
                            <div class="fw-bold text-dark text-truncate" title="{{ $topHotel['hotel']->nama_hotel }}">
                                {{ $topHotel['hotel']->nama_hotel }}
                            </div>
                            <div class="small mt-1">
                                <span class="badge bg-warning text-dark me-1">{{ $topHotel['hotel']->kode }}</span>
                                <span class="text-muted">Vi =</span>
                                <strong class="num text-primary">{{ number_format($topHotel['vi'], 6, '.', '') }}</strong>
                            </div>
                        @else
                            <div class="text-muted small">Belum ada data</div>
                        @endif
                    </div>
                    <span class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-trophy-fill"></i>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Grafik Top 10 & Bobot Kriteria Aktif -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-8">
            <div class="card h-100">
                <div class="card-header py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <h2 class="h6 fw-bold mb-0">Grafik Top 10 Hotel Terbaik</h2>
                        <small class="text-muted">Berdasarkan nilai preferensi kedekatan relatif (Vi) tertinggi</small>
                    </div>
                    <a href="{{ route('ranking.index') }}" class="btn btn-outline-primary btn-sm">
                        Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body">
                    @if (count($top10) > 0)
                        <div style="position: relative; height: 340px;">
                            <canvas id="top10Chart"></canvas>
                        </div>
                    @else
                        <div class="text-center text-muted py-5">
                            <i class="bi bi-bar-chart fs-2 d-block mb-2 text-secondary"></i>
                            <div class="fw-semibold text-dark mb-1">Belum ada data alternatif untuk dihitung.</div>
                            <div class="small mb-3">Unggah file dataset baru berformat <code>.csv</code> di halaman Data Alternatif.</div>
                            <a href="{{ route('hotels.index', ['upload' => 1]) }}" class="btn btn-primary btn-sm">
                                <i class="bi bi-cloud-upload me-1"></i> Unggah Dataset (.csv)
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card h-100">
                <div class="card-header py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <h2 class="h6 fw-bold mb-0">Bobot Kriteria Aktif</h2>
                        <small class="text-muted">Distribusi persentase saat ini</small>
                    </div>
                    <a href="{{ route('criteria.index') }}" class="btn btn-outline-secondary btn-sm">Ubah</a>
                </div>
                <div class="card-body d-flex flex-column gap-3">
                    @foreach ($criteria as $c)
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div class="small fw-semibold text-dark">
                                    {{ $c['kode'] }} &mdash; {{ $c['nama'] }}
                                </div>
                                <span class="badge {{ $c['tipe'] === 'cost' ? 'badge-cost' : 'badge-benefit' }}">
                                    {{ ucfirst($c['tipe']) }}
                                </span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height: 8px;">
                                    <div class="progress-bar {{ $c['tipe'] === 'cost' ? 'bg-danger' : 'bg-success' }}"
                                         role="progressbar"
                                         style="width: {{ min(100, max(0, $c['bobot'])) }}%"
                                         aria-valuenow="{{ $c['bobot'] }}"
                                         aria-valuemin="0"
                                         aria-valuemax="100"></div>
                                </div>
                                <span class="num fw-semibold small" style="min-width: 54px; text-align: right;">
                                    {{ number_format($c['bobot'], 2, '.', '') }}%
                                </span>
                            </div>
                        </div>
                    @endforeach

                    <div class="mt-auto pt-3 border-top small text-muted">
                        <i class="bi bi-info-circle me-1"></i>
                        Perubahan bobot di halaman <strong>Kriteria &amp; Bobot</strong> akan langsung memperbarui grafik dan peringkat di seluruh halaman.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Ringkas Top 5 -->
    <div class="card">
        <div class="card-header py-3 d-flex align-items-center justify-content-between">
            <div>
                <h2 class="h6 fw-bold mb-0">5 Rekomendasi Hotel Teratas</h2>
                <small class="text-muted">Ringkasan cepat peringkat #1 s.d. #5 metode TOPSIS</small>
            </div>
            <a href="{{ route('topsis.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-calculator me-1"></i> Rincian Perhitungan
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 80px;">Rank</th>
                        <th style="width: 80px;">Kode</th>
                        <th>Nama Hotel</th>
                        <th>Lokasi</th>
                        <th class="text-end">Harga Diskon</th>
                        <th class="text-end">Diskon</th>
                        <th class="text-center">Rating</th>
                        <th class="text-center">Skor Lokasi</th>
                        <th class="text-end">Nilai Vi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($top5 as $item)
                        @php $h = $item['hotel']; @endphp
                        <tr>
                            <td class="text-center">
                                <span class="badge {{ $item['rank'] === 1 ? 'bg-warning text-dark' : 'bg-primary bg-opacity-10 text-primary' }} px-2 py-1">
                                    #{{ $item['rank'] }}
                                </span>
                            </td>
                            <td><span class="fw-semibold">{{ $h->kode }}</span></td>
                            <td class="fw-semibold text-dark">{{ $h->nama_hotel }}</td>
                            <td class="text-muted small">{{ $h->lokasi }}</td>
                            <td class="text-end num">Rp {{ number_format((float) $h->harga_diskon, 0, ',', '.') }}</td>
                            <td class="text-end num">{{ number_format((float) $h->persentase_diskon, 2, '.', '') }}%</td>
                            <td class="text-center num">{{ number_format((float) $h->rating_tamu, 1, '.', '') }}</td>
                            <td class="text-center"><span class="badge bg-light text-dark border">{{ $h->skor_lokasi }}/5</span></td>
                            <td class="text-end num fw-bold text-primary">{{ number_format((float) $item['vi'], 6, '.', '') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                Belum ada data alternatif untuk dihitung.
                                <a href="{{ route('hotels.index', ['upload' => 1]) }}" class="ms-1 fw-semibold text-decoration-none">Unggah Dataset (.csv) &rarr;</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    @if (count($top10) > 0)
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const ctx = document.getElementById('top10Chart');
                const fullLabels = @json($chartLabels);
                const shortLabels = @json($chartShortLabels);
                const values = @json($chartValues);

                const colors = values.map((_, idx) => {
                    if (idx === 0) return 'rgba(245, 158, 11, 0.9)';
                    if (idx < 5) return 'rgba(14, 165, 233, 0.85)';
                    return 'rgba(100, 116, 139, 0.7)';
                });

                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: shortLabels,
                        datasets: [{
                            label: 'Nilai Preferensi (Vi)',
                            data: values,
                            backgroundColor: colors,
                            borderRadius: 6,
                            maxBarThickness: 48
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    title: function (items) {
                                        return fullLabels[items[0].dataIndex];
                                    },
                                    label: function (item) {
                                        return 'Vi = ' + Number(item.raw).toFixed(6);
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 1,
                                title: {
                                    display: true,
                                    text: 'Nilai Preferensi (Vi)'
                                },
                                ticks: {
                                    callback: function (value) {
                                        return Number(value).toFixed(2);
                                    }
                                }
                            },
                            x: {
                                title: {
                                    display: true,
                                    text: 'Kode Alternatif Hotel (Top 10)'
                                }
                            }
                        }
                    }
                });
            });
        </script>
    @endif
@endpush
