@extends('layouts.app')

@section('title', 'Edit Hotel')
@section('page-title', 'Edit Data Alternatif')
@section('page-subtitle', 'Perbarui informasi dan nilai kriteria untuk ' . $hotel->kode)

@section('content')
    <div class="card">
        <div class="card-header py-3 d-flex align-items-center justify-content-between">
            <h2 class="h6 fw-bold mb-0">Edit Hotel: {{ $hotel->kode }} &mdash; {{ $hotel->nama_hotel }}</h2>
            <a href="{{ route('hotels.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('hotels.update', $hotel) }}">
                @csrf
                @method('PUT')
                @include('hotels._form', ['hotel' => $hotel])

                <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                    <a href="{{ route('hotels.index') }}" class="btn btn-light border">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
