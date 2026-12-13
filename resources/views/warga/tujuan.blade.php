@extends('layouts.app')

@section('judul', 'Pilih Tujuan Screening')

@section('content')
    <x-tombol-kembali :href="route('warga.menu')" />

    <h2 class="mb-2 text-2xl font-bold text-[color:var(--deep)]">Screening ini untuk siapa?</h2>
    <p class="mb-6">Pilih salah satu yang paling sesuai.</p>

    <div class="space-y-4">
        <x-tombol-menu :href="route('screening.mulai', 'ibu_hamil')"
                       judul="Saya sedang hamil / nifas"
                       deskripsi="Untuk ibu hamil atau ibu yang baru melahirkan" warna="utama" />

        <x-tombol-menu :href="route('screening.mulai', 'dewasa')"
                       judul="Saya sendiri (dewasa)"
                       deskripsi="Untuk yang berusia 18 tahun ke atas" warna="lembut" />

        <x-tombol-menu :href="route('screening.mulai', 'anak')"
                       judul="Anak yang saya dampingi"
                       deskripsi="Sebagai orang tua, wali, pengasuh, atau guru anak usia 4–18 tahun" warna="lembut" />
    </div>
@endsection
