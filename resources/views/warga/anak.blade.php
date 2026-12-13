@extends('layouts.app')

@section('judul', 'Biodata Anak')

@section('content')
    @include('partials.usia-otomatis')

    <x-tombol-kembali :href="route('screening.biodata')" />

    <h2 class="mb-2 text-2xl font-bold text-[color:var(--deep)]">Biodata Anak</h2>
    <p class="mb-6">Isi data anak yang akan diperiksa. Formulir tersedia untuk anak usia 4 sampai 18 tahun.</p>

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-2xl border-2 border-[color:#C62828] bg-[color:#FDECEA] p-4 font-semibold text-[color:#C62828]">
            ⚠ Ada isian yang perlu diperbaiki. Silakan periksa kembali.
        </div>
    @endif

    <form method="POST" action="{{ route('screening.anak.simpan') }}" novalidate>
        @csrf

        <x-isian name="nama_anak" label="Nama anak *" :value="$data['nama_anak'] ?? null" />

        @php
            $tglLahirAnak = isset($data['tanggal_lahir_anak']) ? \Carbon\Carbon::parse($data['tanggal_lahir_anak'])->format('d/m/Y') : null;
        @endphp
        <div x-data="usiaOtomatis(@js(old('tanggal_lahir_anak', $tglLahirAnak ?? '')), @js($formulirAnak))">
            <x-isian name="tanggal_lahir_anak" label="Tanggal lahir anak * (tanggal/bulan/tahun)"
                     :value="$tglLahirAnak"
                     placeholder="dd/mm/yyyy" inputmode="numeric" maxlength="10"
                     hint="Ketik angkanya saja, garis miring terisi otomatis. Contoh: 21/08/2017"
                     x-on:input="lahir = formatTanggal($event.target.value); $event.target.value = lahir" />

            <x-kotak-usia label="Usia anak (terisi otomatis)" />

            {{-- Formulir yang akan diisi, ditentukan dari usia anak --}}
            <template x-if="formulir">
                <div class="mb-5 rounded-xl border-2 border-[color:var(--deep)] bg-[color:var(--soft)] px-4 py-3">
                    <p class="text-sm">Formulir yang akan diisi</p>
                    <p class="text-xl font-bold text-[color:var(--deep)]" x-text="formulir.nama"></p>
                </div>
            </template>

            <template x-if="formulir === false">
                <div class="mb-5 rounded-xl border-2 border-[color:#C62828] bg-[color:#FDECEA] px-4 py-3 font-semibold text-[color:#C62828]">
                    ⚠ Formulir hanya tersedia untuk anak usia 4 sampai 18 tahun.
                </div>
            </template>
        </div>

        <div class="mt-6">
            <x-tombol-kirim>Lanjut</x-tombol-kirim>
        </div>
    </form>
@endsection
