@extends('layouts.app')

@section('judul', 'Masuk Petugas')

@section('content')
    <x-tombol-kembali :href="route('beranda')" />

    <h2 class="mb-2 text-2xl font-bold text-[color:var(--deep)]">Masuk Petugas Puskesmas</h2>
    <p class="mb-6">Masukkan username dan password yang diberikan.</p>

    <form method="POST" action="{{ route('petugas.login.proses') }}" novalidate>
        @csrf

        <x-isian name="email" label="Username / email" autocomplete="username" autofocus />
        <x-isian-password autocomplete="current-password" />

        <div class="mt-6">
            <x-tombol-kirim>Masuk</x-tombol-kirim>
        </div>
    </form>
@endsection
