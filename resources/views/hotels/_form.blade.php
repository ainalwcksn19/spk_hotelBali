@php
    $isEdit = isset($hotel);
@endphp

<div class="row g-3">
    <div class="col-12 col-md-3">
        <label for="kode" class="form-label fw-semibold">Kode Alternatif <span class="text-danger">*</span></label>
        <input type="text"
               id="kode"
               name="kode"
               maxlength="10"
               value="{{ old('kode', $isEdit ? $hotel->kode : ($suggestedKode ?? '')) }}"
               class="form-control @error('kode') is-invalid @enderror"
               placeholder="Mis. A151"
               required>
        @error('kode')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-5">
        <label for="nama_hotel" class="form-label fw-semibold">Nama Hotel <span class="text-danger">*</span></label>
        <input type="text"
               id="nama_hotel"
               name="nama_hotel"
               value="{{ old('nama_hotel', $isEdit ? $hotel->nama_hotel : '') }}"
               class="form-control @error('nama_hotel') is-invalid @enderror"
               placeholder="Nama lengkap hotel"
               required>
        @error('nama_hotel')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-4">
        <label for="lokasi" class="form-label fw-semibold">Lokasi <span class="text-danger">*</span></label>
        <input type="text"
               id="lokasi"
               name="lokasi"
               value="{{ old('lokasi', $isEdit ? $hotel->lokasi : '') }}"
               class="form-control @error('lokasi') is-invalid @enderror"
               placeholder="Mis. Kuta, Bali"
               required>
        @error('lokasi')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-4">
        <label for="harga_diskon" class="form-label fw-semibold">
            C1: Harga Diskon (Rp) <span class="badge badge-cost ms-1">Cost</span>
        </label>
        <input type="number"
               step="0.01"
               min="0"
               id="harga_diskon"
               name="harga_diskon"
               value="{{ old('harga_diskon', $isEdit ? (float) $hotel->harga_diskon : '') }}"
               class="form-control @error('harga_diskon') is-invalid @enderror"
               placeholder="Mis. 850000"
               required>
        @error('harga_diskon')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-4">
        <label for="persentase_diskon" class="form-label fw-semibold">
            C2: Persentase Diskon (%) <span class="badge badge-benefit ms-1">Benefit</span>
        </label>
        <input type="number"
               step="0.01"
               min="0"
               max="100"
               id="persentase_diskon"
               name="persentase_diskon"
               value="{{ old('persentase_diskon', $isEdit ? (float) $hotel->persentase_diskon : '') }}"
               class="form-control @error('persentase_diskon') is-invalid @enderror"
               placeholder="0 - 100"
               required>
        @error('persentase_diskon')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-4">
        <label for="rating_tamu" class="form-label fw-semibold">
            C3: Rating Tamu (0&ndash;10) <span class="badge badge-benefit ms-1">Benefit</span>
        </label>
        <input type="number"
               step="0.1"
               min="0"
               max="10"
               id="rating_tamu"
               name="rating_tamu"
               value="{{ old('rating_tamu', $isEdit ? (float) $hotel->rating_tamu : '') }}"
               class="form-control @error('rating_tamu') is-invalid @enderror"
               placeholder="Mis. 8.7"
               required>
        @error('rating_tamu')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-6">
        <label for="skor_lokasi" class="form-label fw-semibold">
            C4: Skor Lokasi (1&ndash;5) <span class="badge badge-benefit ms-1">Benefit</span>
        </label>
        <select id="skor_lokasi"
                name="skor_lokasi"
                class="form-select @error('skor_lokasi') is-invalid @enderror"
                required>
            <option value="">-- Pilih Skor Lokasi --</option>
            @foreach ([5 => '5 - Sangat Strategis', 4 => '4 - Strategis', 3 => '3 - Cukup Strategis', 2 => '2 - Agak Jauh', 1 => '1 - Jauh'] as $val => $label)
                <option value="{{ $val }}" {{ (string) old('skor_lokasi', $isEdit ? $hotel->skor_lokasi : '') === (string) $val ? 'selected' : '' }}>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('skor_lokasi')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>
