@extends('layouts.app')

@section('title', 'Tambah Hotel')
@section('page-title', 'Tambah Data Alternatif')
@section('page-subtitle', 'Tambahkan alternatif hotel baru untuk diikutsertakan dalam perhitungan TOPSIS')

@section('content')
    <div class="card">
        <div class="card-header py-3 d-flex align-items-center justify-content-between">
            <h2 class="h6 fw-bold mb-0">Form Tambah Hotel</h2>
            <a href="{{ route('hotels.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('hotels.store') }}">
                @csrf
                @include('hotels._form')

                <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                    <a href="{{ route('hotels.index') }}" class="btn btn-light border">Batal</a>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-save me-1"></i> Simpan Hotel
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
