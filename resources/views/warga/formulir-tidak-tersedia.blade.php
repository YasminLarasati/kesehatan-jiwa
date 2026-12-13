@extends('layouts.app')

@section('judul', 'Formulir belum tersedia')

@section('content')
    <x-tombol-kembali :href="route('screening.tujuan')" />

    <div class="rounded-2xl border-2 border-[color:var(--beige)] bg-[color:var(--soft)] p-5 shadow-sm">
        <h2 class="mb-2 text-xl font-bold text-[color:var(--deep)]">Formulir belum tersedia</h2>
        <p>Mohon maaf, formulir untuk data yang Anda isi belum tersedia. Silakan hubungi petugas puskesmas.</p>
        @if (config('puskesmas.kontak'))
            <p class="mt-3 font-semibold">Kontak: {{ config('puskesmas.kontak') }}</p>
        @endif
    </div>
@endsection
