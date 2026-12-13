@extends('layouts.app')

@section('judul', 'Formulir (sementara)')

@section('content')
    <a href="{{ $tujuan === 'anak' ? route('screening.anak') : route('screening.biodata') }}"
       class="mb-4 inline-block text-[color:var(--deep)] underline">← Kembali</a>

    <div class="space-y-4 rounded-2xl border border-[color:var(--beige)] bg-[color:var(--soft)] p-5 shadow-sm">
        <p class="font-semibold text-[color:var(--deep)]">Halaman sementara (cek data)</p>

        <div>
            <p class="font-semibold">Pengisi</p>
            <p>{{ $pengisi['nama_pengisi'] }}, {{ $pengisi['usia'] }} tahun</p>
            <p class="text-base">Peran: {{ $pengisi['peran_pengisi'] }}</p>
        </div>

        @if ($anak)
            <div>
                <p class="font-semibold">Anak</p>
                <p>{{ $anak['nama_anak'] }}, {{ $anak['usia_anak'] }} tahun</p>
            </div>
        @endif

        <div>
            <p class="font-semibold">Formulir terpilih</p>
            @if ($formulir)
                <p>{{ $formulir->nama_form }} (versi {{ $formulir->versi_form }})</p>
            @else
                <p>Formulir untuk data ini belum tersedia.</p>
            @endif
        </div>

        <p class="text-base">Halaman pertanyaan dibuat di langkah berikutnya.</p>
    </div>
@endsection
