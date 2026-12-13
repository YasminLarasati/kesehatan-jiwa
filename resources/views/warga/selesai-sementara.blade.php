@extends('layouts.app')

@section('judul', 'Selesai (sementara)')

@section('content')
    <div class="space-y-3 rounded-2xl border-2 border-[color:var(--beige)] bg-[color:var(--soft)] p-5 shadow-sm">
        <p class="font-semibold text-[color:var(--deep)]">Halaman sementara</p>
        <p>Semua pertanyaan <strong>{{ $formulir->nama_form }}</strong> sudah terjawab
           ({{ $terjawab }} dari {{ $total }}).</p>
        <p class="text-base">Menyimpan ke database, menghitung skor, dan halaman hasil dibuat di langkah berikutnya (Tahap 2D).</p>
    </div>

    <div class="mt-6">
        <a href="{{ route('screening.pertanyaan', 1) }}" class="text-[color:var(--deep)] underline">← Lihat kembali jawaban</a>
    </div>
@endsection
