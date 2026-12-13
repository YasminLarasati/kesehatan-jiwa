@extends('layouts.app')

@section('judul', 'Menu')

@section('content')
    <x-tombol-kembali :href="route('beranda')" />

    <h2 class="mb-6 text-2xl font-bold text-[color:var(--deep)]">Menu</h2>

    <div class="space-y-4">
        {{-- Link Google Drive diatur di .env (PUSKESMAS_LINK_INFO), dibuka di tab baru --}}
        <x-tombol-menu :href="config('puskesmas.link_info_kesehatan')"
                       target="_blank" rel="noopener"
                       judul="INFO KESEHATAN"
                       deskripsi="Baca informasi kesehatan dari puskesmas" warna="lembut" />

        <x-tombol-menu :href="route('screening.tujuan')"
                       judul="SCREENING KESEHATAN JIWA"
                       deskripsi="Isi pertanyaan untuk mengetahui kondisi kesehatan jiwa" warna="utama" />
    </div>
@endsection
