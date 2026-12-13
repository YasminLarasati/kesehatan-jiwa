@extends('layouts.app')

@section('judul', 'Halaman Uji')

@section('content')
    <h2 class="mb-4 text-2xl font-bold text-[color:var(--deep)]">Selamat datang</h2>
    <p class="mb-6">Ini halaman uji. Jika tampilan rapi dan hasil usia di bawah berubah otomatis, berarti layout dan Alpine.js sudah berfungsi.</p>

    <div class="space-y-4">
        <x-tombol-menu href="#" judul="Saya Warga" deskripsi="Isi screening tanpa login" warna="utama" />
        <x-tombol-menu href="#" judul="Saya Petugas Puskesmas" deskripsi="Masuk dengan akun petugas" warna="lembut" />
    </div>

    {{-- Uji usia otomatis (contoh kecil untuk Tahap 2) --}}
    <div class="mt-8 rounded-2xl border border-[color:var(--beige)] bg-[color:var(--soft)] p-5 shadow-sm"
         x-data="{
             lahir: '',
             get usia() {
                 if (!this.lahir) return '-';
                 const l = new Date(this.lahir), n = new Date();
                 let u = n.getFullYear() - l.getFullYear();
                 const m = n.getMonth() - l.getMonth();
                 if (m < 0 || (m === 0 && n.getDate() < l.getDate())) u--;
                 return u >= 0 ? u + ' tahun' : '-';
             }
         }">
        <label class="mb-2 block font-semibold text-[color:var(--deep)]">Tanggal lahir</label>
        <input type="date" x-model="lahir"
               class="w-full rounded-xl border-2 border-[color:var(--beige)] bg-[color:var(--soft)] p-3 focus:border-[color:var(--sage)] focus:outline-none">
        <p class="mt-3">Usia: <strong x-text="usia"></strong></p>
    </div>
@endsection
