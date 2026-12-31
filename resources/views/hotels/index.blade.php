@extends('layouts.app')

@section('title', 'Data Alternatif')
@section('page-title', 'Data Alternatif Hotel')
@section('page-subtitle', 'Kelola daftar alternatif hotel di Bali beserta nilai kriteria C1 s.d. C4')

@section('content')
    <!-- Toolbar Pencarian, Filter & Tambah -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('hotels.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-5">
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

                <div class="col-12 col-md-4">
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

                <div class="col-12 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                    @if ($search !== '' || $lokasi !== '')
                        <a href="{{ route('hotels.index') }}" class="btn btn-outline-secondary" title="Reset filter">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Daftar Hotel -->
    <div class="card">
        <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="h6 fw-bold mb-0">Daftar Alternatif Hotel</h2>
                <small class="text-muted">
                    Menampilkan {{ $hotels->firstItem() ?? 0 }}&ndash;{{ $hotels->lastItem() ?? 0 }} dari {{ $hotels->total() }} hotel
                    @if (($search !== '' || $lokasi !== '') && $totalAll > 0)
                        (total dataset: {{ $totalAll }} hotel)
                    @endif
                </small>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <form method="POST"
                      action="{{ route('hotels.clear') }}"
                      onsubmit="return confirm('Yakin ingin MENGOSONGKAN seluruh data hotel ({{ $totalAll }} data)? Data kriteria dan bobot tetap aman.');">
                    @csrf
                    <button type="submit"
                            class="btn btn-outline-danger btn-sm"
                            {{ $totalAll === 0 ? 'disabled' : '' }}>
                        <i class="bi bi-trash3 me-1"></i> Kosongkan Dataset
                    </button>
                </form>

                <button type="button"
                        class="btn btn-primary btn-sm"
                        data-bs-toggle="modal"
                        data-bs-target="#importCsvModal">
                    <i class="bi bi-cloud-upload me-1"></i> Unggah Dataset (.csv)
                </button>

                <a href="{{ route('hotels.template') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-download me-1"></i> Download Template CSV
                </a>

                <a href="{{ route('hotels.create') }}" class="btn btn-success btn-sm">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Hotel
                </a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 75px;">Kode</th>
                        <th>Nama Hotel</th>
                        <th>Lokasi</th>
                        <th class="text-end">C1: Harga Diskon</th>
                        <th class="text-end">C2: Diskon (%)</th>
                        <th class="text-center">C3: Rating</th>
                        <th class="text-center">C4: Skor Lokasi</th>
                        <th class="text-center" style="width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($hotels as $hotel)
                        <tr>
                            <td><span class="badge bg-light text-dark border num">{{ $hotel->kode }}</span></td>
                            <td class="fw-semibold text-dark">{{ $hotel->nama_hotel }}</td>
                            <td class="text-muted small">{{ $hotel->lokasi }}</td>
                            <td class="text-end num">Rp {{ number_format((float) $hotel->harga_diskon, 0, ',', '.') }}</td>
                            <td class="text-end num">{{ number_format((float) $hotel->persentase_diskon, 2, '.', '') }}%</td>
                            <td class="text-center num">{{ number_format((float) $hotel->rating_tamu, 1, '.', '') }}</td>
                            <td class="text-center">
                                <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25">
                                    {{ $hotel->skor_lokasi }} / 5
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('hotels.edit', $hotel) }}"
                                       class="btn btn-outline-primary btn-sm"
                                       title="Edit {{ $hotel->kode }}">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <form method="POST"
                                          action="{{ route('hotels.destroy', $hotel) }}"
                                          onsubmit="return confirm('Yakin ingin menghapus data hotel {{ $hotel->kode }} ({{ addslashes($hotel->nama_hotel) }})?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="btn btn-outline-danger btn-sm"
                                                title="Hapus {{ $hotel->kode }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                @if ($totalAll === 0)
                                    <div class="fw-semibold text-dark mb-1">Dataset hotel saat ini masih kosong (0 data).</div>
                                    <div class="small mb-3">Unggah file dataset berformat <code>.csv</code> untuk memulai perhitungan TOPSIS, atau unduh template terlebih dahulu.</div>
                                    <div class="d-inline-flex flex-wrap justify-content-center gap-2">
                                        <button type="button"
                                                class="btn btn-primary btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#importCsvModal">
                                            <i class="bi bi-cloud-upload me-1"></i> Unggah Dataset (.csv)
                                        </button>
                                        <a href="{{ route('hotels.template') }}" class="btn btn-outline-secondary btn-sm">
                                            <i class="bi bi-download me-1"></i> Download Template CSV
                                        </a>
                                        <a href="{{ route('hotels.create') }}" class="btn btn-outline-success btn-sm">
                                            <i class="bi bi-plus-circle me-1"></i> Tambah Manual
                                        </a>
                                    </div>
                                @else
                                    <div class="mb-2">Tidak ada data hotel yang sesuai dengan pencarian.</div>
                                    <a href="{{ route('hotels.index') }}" class="btn btn-outline-secondary btn-sm">Reset Filter</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($hotels->hasPages())
            <div class="card-footer bg-white py-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="small text-muted">
                        Halaman {{ $hotels->currentPage() }} dari {{ $hotels->lastPage() }}
                    </div>
                    <div>
                        {{ $hotels->links() }}
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Modal Unggah Dataset CSV -->
    <div class="modal fade" id="importCsvModal" tabindex="-1" aria-labelledby="importCsvModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('hotels.import') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="importCsvModalLabel">
                            <i class="bi bi-cloud-upload text-primary me-1"></i> Unggah Dataset Hotel (.csv)
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-light border small mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <span class="fw-semibold text-dark">Format Header CSV yang Didukung</span>
                                <a href="{{ route('hotels.template') }}" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-download me-1"></i> Download Template CSV
                                </a>
                            </div>
                            <code class="d-block bg-white border rounded px-2 py-1 mb-2 text-break">
                                kode,nama_hotel,lokasi,harga_diskon,persentase_diskon,rating_tamu,skor_lokasi
                            </code>
                            <ul class="mb-0 ps-3 text-muted">
                                <li><strong>Wajib (tepat 7 kolom):</strong> header sesuai urutan atau nama kolom di atas.</li>
                                <li><strong>Isi wajib:</strong> <code>nama_hotel</code>, <code>lokasi</code>, <code>harga_diskon</code> (&ge; 0), <code>persentase_diskon</code> (0&ndash;100), <code>rating_tamu</code> (0&ndash;10), <code>skor_lokasi</code> (bilangan bulat 1&ndash;5).</li>
                                <li><strong>Isi boleh kosong:</strong> <code>kode</code> (otomatis dibuat <code>A1, A2, ...</code> jika selnya dikosongkan).</li>
                                <li>Delimiter koma (<code>,</code>) maupun titik koma (<code>;</code>) dari Excel sama-sama didukung.</li>
                            </ul>
                        </div>

                        <div class="mb-3">
                            <label for="csvFileInput" class="form-label fw-semibold">
                                Pilih File Dataset (.csv) <span class="text-danger">*</span>
                            </label>
                            <input type="file"
                                   id="csvFileInput"
                                   name="file"
                                   accept=".csv"
                                   class="form-control @error('file') is-invalid @enderror"
                                   required>
                            <div class="form-text">Maksimal ukuran file 5 MB. Format wajib <code>.csv</code>.</div>
                            @error('file')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @if ($totalAll > 0)
                            <div class="mb-1">
                                <label class="form-label fw-semibold d-block">Mode Penyimpanan Data</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="mode" id="modeReplace" value="replace" checked>
                                    <label class="form-check-label" for="modeReplace">
                                        <strong>Timpa data lama</strong>
                                        <span class="text-muted small d-block">Menghapus {{ $totalAll }} data hotel saat ini lalu menggantinya dengan isi file CSV. Tabel kriteria dan bobot tidak berubah.</span>
                                    </label>
                                </div>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="radio" name="mode" id="modeAppend" value="append">
                                    <label class="form-check-label" for="modeAppend">
                                        <strong>Tambahkan ke data yang ada</strong>
                                        <span class="text-muted small d-block">Menyimpan baris baru di bawah {{ $totalAll }} data hotel yang sudah ada (kode harus unik).</span>
                                    </label>
                                </div>
                            </div>
                        @else
                            <input type="hidden" name="mode" value="append">
                            <div class="small text-muted">
                                <i class="bi bi-info-circle me-1"></i>
                                Tabel hotel sedang kosong &mdash; seluruh data valid dari file CSV akan langsung dimasukkan.
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-cloud-upload me-1"></i> Import Dataset CSV
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const params = new URLSearchParams(window.location.search);
        const shouldOpenModal = params.get('upload') === '1' || {{ $errors->has('file') ? 'true' : 'false' }};
        if (shouldOpenModal) {
            const modalEl = document.getElementById('importCsvModal');
            if (modalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        }
    });
</script>
@endpush
