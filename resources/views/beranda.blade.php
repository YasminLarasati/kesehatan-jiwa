@extends('layouts.app')

@section('judul', 'Beranda')

@section('content')
    <h2 class="mb-2 text-2xl font-bold text-[color:var(--deep)]">Selamat Datang Warga RT 05 RW 02 Kelurahan Siwalankerto</h2>
    <p class="mb-6">Silakan pilih peran Anda untuk melanjutkan.</p>

    <div class="space-y-4">
        <x-tombol-menu :href="route('warga.menu')" judul="Saya Warga"
                       deskripsi="Isi screening tanpa perlu login" warna="utama" />

        <x-tombol-menu :href="route('login')" judul="Saya Petugas Puskesmas"
                       deskripsi="Masuk dengan akun petugas" warna="lembut" />
    </div>
    
@endsection
