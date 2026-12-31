@extends('layouts.app')

@section('title', 'Kriteria & Bobot')
@section('page-title', 'Kriteria & Bobot')
@section('page-subtitle', 'Atur bobot kepentingan masing-masing kriteria (total wajib tepat 100%)')

@section('content')
    @php
        $isValidInitial = abs($totalBobot - 100.0) < 0.01;
        $barColors = [
            'C1' => '#dc2626',
            'C2' => '#0ea5e9',
            'C3' => '#16a34a',
            'C4' => '#f59e0b',
        ];
    @endphp

    <!-- Ringkasan Live Total Bobot -->
    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <div class="fw-semibold text-dark">
                    <i class="bi bi-pie-chart me-1 text-primary"></i>
                    Indikator Total Bobot (Live)
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span id="liveSumText" class="num fs-5 fw-bold {{ $isValidInitial ? 'text-success' : 'text-danger' }}">
                        {{ number_format($totalBobot, 2, '.', '') }}%
                    </span>
                    <span id="liveSumBadge" class="badge {{ $isValidInitial ? 'bg-success' : 'bg-danger' }}">
                        {{ $isValidInitial ? 'Valid (= 100%)' : 'Tidak Valid (≠ 100%)' }}
                    </span>
                </div>
            </div>

            <!-- Visual Stacked Proportion Bar -->
            <div class="progress" style="height: 14px;" id="weightProgressBar">
                @foreach ($criterias as $c)
                    @php
                        $val = (float) old("bobot.{$c->id}", $c->bobot);
                        $color = $barColors[$c->kode] ?? '#64748b';
                    @endphp
                    <div class="progress-bar"
                         data-bar-id="{{ $c->id }}"
                         role="progressbar"
                         style="width: {{ min(100, max(0, $val)) }}%; background-color: {{ $color }};"
                         title="{{ $c->kode }}: {{ number_format($val, 2, '.', '') }}%"></div>
                @endforeach
            </div>

            <div class="d-flex flex-wrap gap-3 mt-2 small text-muted">
                @foreach ($criterias as $c)
                    <span>
                        <span class="d-inline-block rounded-circle me-1" style="width: 10px; height: 10px; background-color: {{ $barColors[$c->kode] ?? '#64748b' }};"></span>
                        {{ $c->kode }}: {{ $c->nama }}
                    </span>
                @endforeach
            </div>

            <!-- Alert Error Client-Side jika total ≠ 100% -->
            <div id="clientErrorAlert" class="alert alert-danger d-none mt-3 mb-0 py-2 small" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                <span id="clientErrorMsg"></span>
            </div>
        </div>
    </div>

    <!-- Form Utama Edit Bobot Kriteria -->
    <div class="card mb-3">
        <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="h6 fw-bold mb-0">Daftar Kriteria &amp; Pembobotan</h2>
                <small class="text-muted">Ubah nilai persentase bobot C1&ndash;C4, lalu klik Simpan Perubahan</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" id="btnNormalize" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-magic me-1"></i> Normalisasi Otomatis
                </button>
                <button type="submit" form="resetWeightsForm" class="btn btn-outline-secondary btn-sm"
                        onclick="return confirm('Kembalikan seluruh bobot ke nilai rujukan default (40% / 20% / 30% / 10%)?');">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset ke Bobot Rujukan (40/20/30/10)
                </button>
            </div>
        </div>

        <form method="POST" action="{{ route('criteria.update') }}" id="criteriaForm" novalidate>
            @csrf
            @method('PUT')

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 75px;">Kode</th>
                            <th>Nama Kriteria</th>
                            <th class="text-center" style="width: 110px;">Atribut</th>
                            <th style="width: 170px;">Bobot (%)</th>
                            <th class="text-center" style="width: 120px;">Nilai w<sub>j</sub></th>
                            <th>Keterangan / Landasan Jurnal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($criterias as $criteria)
                            @php
                                $inputVal = old("bobot.{$criteria->id}", number_format((float) $criteria->bobot, 2, '.', ''));
                                $isCost = strtolower($criteria->tipe) === 'cost';
                                $defaultW = $defaultWeights[$criteria->kode] ?? null;
                            @endphp
                            <tr>
                                <td>
                                    <span class="badge bg-dark num">{{ $criteria->kode }}</span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $criteria->nama }}</div>
                                    @if ($defaultW !== null)
                                        <small class="text-muted">Rujukan: {{ number_format($defaultW, 0) }}%</small>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $isCost ? 'badge-cost' : 'badge-benefit' }} px-2 py-1">
                                        <i class="bi {{ $isCost ? 'bi-arrow-down-circle' : 'bi-arrow-up-circle' }} me-1"></i>
                                        {{ ucfirst($criteria->tipe) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               max="100"
                                               name="bobot[{{ $criteria->id }}]"
                                               value="{{ $inputVal }}"
                                               data-criteria-id="{{ $criteria->id }}"
                                               data-criteria-kode="{{ $criteria->kode }}"
                                               class="form-control num fw-semibold text-end bobot-input @error('bobot.'.$criteria->id) is-invalid @enderror"
                                               required>
                                        <span class="input-group-text">%</span>
                                    </div>
                                    @error('bobot.'.$criteria->id)
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </td>
                                <td class="text-center num text-muted" data-w-display="{{ $criteria->id }}">
                                    {{ number_format(((float) $inputVal) / 100, 4, '.', '') }}
                                </td>
                                <td class="small text-muted">
                                    {{ $criteria->keterangan ?: '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light">
                        <tr class="fw-bold">
                            <td colspan="3" class="text-end">Total Bobot:</td>
                            <td class="text-end pe-4 num">
                                <span id="tableSumText" class="{{ $isValidInitial ? 'text-success' : 'text-danger' }}">
                                    {{ number_format($totalBobot, 2, '.', '') }}%
                                </span>
                            </td>
                            <td class="text-center num" id="tableWSumText">
                                {{ number_format($totalBobot / 100, 4, '.', '') }}
                            </td>
                            <td class="small fw-normal text-muted" id="tableSumHint">
                                Target tepat 100.00% (w = 1.0000)
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="card-footer bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="small text-muted">
                    <i class="bi bi-info-circle me-1"></i>
                    Rumus bobot ternormalisasi pada TOPSIS: <code>w<sub>j</sub> = bobot<sub>j</sub> / 100</code>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('topsis.index') }}" class="btn btn-outline-secondary btn-sm">
                        Lihat Perhitungan TOPSIS
                    </a>
                    <button type="submit" id="btnSaveCriteria" class="btn btn-success btn-sm px-3">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Form Terpisah untuk Reset ke Bobot Rujukan -->
    <form method="POST" action="{{ route('criteria.reset') }}" id="resetWeightsForm" class="d-none">
        @csrf
    </form>

    <!-- Catatan Atribut Cost vs Benefit -->
    <div class="row g-3">
        <div class="col-12 col-md-6">
            <div class="card h-100 border-danger border-opacity-25">
                <div class="card-body py-3">
                    <div class="fw-semibold text-danger mb-1">
                        <i class="bi bi-arrow-down-circle me-1"></i> Atribut Cost (Semakin Kecil Semakin Baik)
                    </div>
                    <p class="small text-muted mb-0">
                        Pada kriteria <strong>C1 (Harga Diskon)</strong>, nilai harga yang lebih rendah lebih disukai sehingga solusi ideal positif (A<sup>+</sup>) menggunakan nilai <code>MIN</code> dan solusi ideal negatif (A<sup>&minus;</sup>) menggunakan <code>MAX</code>.
                    </p>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6">
            <div class="card h-100 border-success border-opacity-25">
                <div class="card-body py-3">
                    <div class="fw-semibold text-success mb-1">
                        <i class="bi bi-arrow-up-circle me-1"></i> Atribut Benefit (Semakin Besar Semakin Baik)
                    </div>
                    <p class="small text-muted mb-0">
                        Pada kriteria <strong>C2 (Persentase Diskon)</strong>, <strong>C3 (Rating Tamu)</strong>, dan <strong>C4 (Skor Lokasi)</strong>, nilai yang lebih tinggi lebih disukai sehingga A<sup>+</sup> menggunakan <code>MAX</code> dan A<sup>&minus;</sup> menggunakan <code>MIN</code>.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const inputs = Array.from(document.querySelectorAll('.bobot-input'));
        const form = document.getElementById('criteriaForm');
        const btnNormalize = document.getElementById('btnNormalize');
        const liveSumText = document.getElementById('liveSumText');
        const liveSumBadge = document.getElementById('liveSumBadge');
        const tableSumText = document.getElementById('tableSumText');
        const tableWSumText = document.getElementById('tableWSumText');
        const tableSumHint = document.getElementById('tableSumHint');
        const clientErrorAlert = document.getElementById('clientErrorAlert');
        const clientErrorMsg = document.getElementById('clientErrorMsg');

        function parseVal(input) {
            const val = parseFloat(input.value);
            return Number.isFinite(val) && val >= 0 ? val : 0;
        }

        function updateLiveSum() {
            let sum = 0;

            inputs.forEach(function (input) {
                const val = parseVal(input);
                const id = input.dataset.criteriaId;
                sum += val;

                const wDisplay = document.querySelector('[data-w-display="' + id + '"]');
                if (wDisplay) {
                    wDisplay.textContent = (val / 100).toFixed(4);
                }

                const bar = document.querySelector('[data-bar-id="' + id + '"]');
                if (bar) {
                    bar.style.width = Math.min(100, Math.max(0, val)) + '%';
                    bar.title = input.dataset.criteriaKode + ': ' + val.toFixed(2) + '%';
                }
            });

            const roundedSum = Math.round(sum * 100) / 100;
            const isValid = Math.abs(roundedSum - 100) < 0.005;

            liveSumText.textContent = roundedSum.toFixed(2) + '%';
            tableSumText.textContent = roundedSum.toFixed(2) + '%';
            tableWSumText.textContent = (roundedSum / 100).toFixed(4);

            liveSumText.classList.toggle('text-success', isValid);
            liveSumText.classList.toggle('text-danger', !isValid);
            tableSumText.classList.toggle('text-success', isValid);
            tableSumText.classList.toggle('text-danger', !isValid);

            liveSumBadge.textContent = isValid ? 'Valid (= 100%)' : 'Tidak Valid (≠ 100%)';
            liveSumBadge.classList.toggle('bg-success', isValid);
            liveSumBadge.classList.toggle('bg-danger', !isValid);

            if (isValid) {
                const diffText = 'Siap disimpan (total tepat 100.00%)';
                tableSumHint.textContent = diffText;
                clientErrorAlert.classList.add('d-none');
            } else {
                const diff = (100 - roundedSum).toFixed(2);
                tableSumHint.textContent = diff > 0
                    ? 'Kurang ' + diff + '% untuk mencapai 100.00%'
                    : 'Lebih ' + Math.abs(diff).toFixed(2) + '% dari 100.00%';
            }

            return { roundedSum, isValid };
        }

        inputs.forEach(function (input) {
            input.addEventListener('input', updateLiveSum);
            input.addEventListener('change', updateLiveSum);
        });

        // Tombol Normalisasi Otomatis (menyesuaikan proporsi agar tepat 100.00%)
        btnNormalize.addEventListener('click', function () {
            const values = inputs.map(parseVal);
            const total = values.reduce((acc, v) => acc + v, 0);

            if (total <= 0) {
                // Jika semua 0, bagi rata
                const equal = Math.floor((10000 / inputs.length)) / 100;
                let assigned = 0;
                inputs.forEach(function (input, idx) {
                    if (idx === inputs.length - 1) {
                        input.value = (100 - assigned).toFixed(2);
                    } else {
                        input.value = equal.toFixed(2);
                        assigned += equal;
                    }
                });
            } else {
                // Proporsional, dengan sisa pembulatan ditambahkan ke bobot terbesar
                const normalized = values.map(v => Math.round((v / total) * 10000) / 100);
                const sumNorm = normalized.reduce((acc, v) => acc + v, 0);
                const residual = Math.round((100 - sumNorm) * 100) / 100;

                if (Math.abs(residual) > 0) {
                    let maxIdx = 0;
                    for (let i = 1; i < normalized.length; i++) {
                        if (normalized[i] > normalized[maxIdx]) maxIdx = i;
                    }
                    normalized[maxIdx] = Math.round((normalized[maxIdx] + residual) * 100) / 100;
                }

                inputs.forEach(function (input, idx) {
                    input.value = normalized[idx].toFixed(2);
                });
            }

            updateLiveSum();
            clientErrorAlert.classList.add('d-none');
        });

        // Validasi sebelum submit
        form.addEventListener('submit', function (e) {
            const { roundedSum, isValid } = updateLiveSum();
            if (!isValid) {
                e.preventDefault();
                clientErrorMsg.textContent =
                    'Total bobot harus tepat 100.00% sebelum disimpan. Total saat ini adalah ' +
                    roundedSum.toFixed(2) +
                    '%. Silakan sesuaikan angka atau klik tombol "Normalisasi Otomatis".';
                clientErrorAlert.classList.remove('d-none');
                clientErrorAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });

        // Jalankan saat halaman pertama kali dibuka
        updateLiveSum();
    });
</script>
@endpush
