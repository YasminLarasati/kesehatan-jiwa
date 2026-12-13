@extends('layouts.app')

@section('judul', 'Biodata (sementara)')

@section('content')
    <a href="{{ route('screening.tujuan') }}" class="mb-4 inline-block text-[color:var(--deep)] underline">← Kembali</a>

    <div class="rounded-2xl border border-[color:var(--beige)] bg-[color:var(--soft)] p-5 shadow-sm">
        <p class="mb-2 font-semibold text-[color:var(--deep)]">Halaman sementara</p>
        <p>Tujuan yang Anda pilih tersimpan: <strong>{{ $tujuan }}</strong></p>
        <p class="mt-2 text-base">Formulir biodata asli dibuat di langkah berikutnya.</p>
    </div>
@endsection
