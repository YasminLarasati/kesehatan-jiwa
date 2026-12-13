@extends('layouts.app')

@section('judul', 'Biodata')

@section('content')
    @include('partials.usia-otomatis')

    @php
        $judul = match ($tujuan) {
            'ibu_hamil' => 'Biodata Ibu',
            'dewasa'    => 'Biodata Anda',
            default     => 'Biodata Pengisi',
        };
    @endphp

    <x-tombol-kembali :href="route('screening.tujuan')" />

    <h2 class="mb-2 text-2xl font-bold text-[color:var(--deep)]">{{ $judul }}</h2>
    <p class="mb-6">
        @if ($tujuan === 'anak')
            Isi data <strong>Anda sebagai pengisi</strong>. Data anak diisi di halaman berikutnya.
        @else
            Lengkapi data berikut. Isian bertanda * wajib diisi.
        @endif
    </p>

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-2xl border-2 border-[color:#C62828] bg-[color:#FDECEA] p-4 font-semibold text-[color:#C62828]">
            ⚠ Ada isian yang perlu diperbaiki. Silakan periksa kembali.
        </div>
    @endif

    <form method="POST" action="{{ route('screening.biodata.simpan') }}" novalidate>
        @csrf

        <x-isian name="nama_pengisi" label="Nama lengkap *" :value="$data['nama_pengisi'] ?? null" autocomplete="name" />

        <x-isian name="alamat" type="textarea" label="Alamat *" :value="$data['alamat'] ?? null" autocomplete="street-address" />

        @php
            // Tanggal disimpan di session dalam format Y-m-d; ditampilkan sebagai hari/bulan/tahun.
            $tglLahir = isset($data['tanggal_lahir']) ? \Carbon\Carbon::parse($data['tanggal_lahir'])->format('d/m/Y') : null;
        @endphp
        <div x-data="usiaOtomatis(@js(old('tanggal_lahir', $tglLahir ?? '')))">
            <x-isian name="tanggal_lahir" label="Tanggal lahir * (tanggal/bulan/tahun)"
                     :value="$tglLahir"
                     placeholder="dd/mm/yyyy" inputmode="numeric" maxlength="10" autocomplete="bday"
                     hint="Ketik angkanya saja, garis miring terisi otomatis. Contoh: 15/03/1995"
                     x-on:input="lahir = formatTanggal($event.target.value); $event.target.value = lahir" />
            <x-kotak-usia />
        </div>

        @if ($tujuan === 'anak')
            <div class="mb-5">
                <label for="peran" class="mb-2 block font-semibold text-[color:var(--deep)]">Peran Anda terhadap anak *</label>
                <select id="peran" name="peran"
                        class="w-full rounded-xl border-2 bg-[color:var(--soft)] p-3 focus:border-[color:var(--sage)] focus:outline-none {{ $errors->has('peran') ? 'border-[color:#C62828]' : 'border-[color:var(--beige)]' }}">
                    <option value="">-- Pilih peran --</option>
                    @foreach (config('puskesmas.peran_pengisi_anak') as $kode => $nama)
                        <option value="{{ $kode }}" @selected(old('peran', $data['peran_pengisi'] ?? null) === $kode)>{{ $nama }}</option>
                    @endforeach
                </select>
                @error('peran')
                    <p class="mt-1 text-base font-semibold text-[color:#C62828]">⚠ {{ $message }}</p>
                @enderror
            </div>
        @endif

        <x-isian name="no_hp" type="tel" label="No. HP / WhatsApp (boleh dikosongkan)"
                 :value="$data['no_hp'] ?? null"
                 hint="Agar puskesmas dapat menghubungi Anda bila diperlukan." autocomplete="tel" />

        {{-- Persetujuan: kotak berubah MERAH bila belum dicentang --}}
        <label class="mb-2 flex items-start gap-3 rounded-2xl border-2 p-4
                      {{ $errors->has('consent') ? 'border-[color:#C62828] bg-[color:#FDECEA]' : 'border-[color:var(--beige)] bg-[color:var(--soft)]' }}">
            <input type="checkbox" name="consent" value="1"
                   class="mt-1 h-6 w-6 shrink-0 accent-[color:var(--deep)]"
                   @checked(old('consent', isset($data['consent_at']) ? '1' : null) === '1')>
            <span class="{{ $errors->has('consent') ? 'text-[color:#C62828]' : '' }}">Saya bersedia mengisi screening ini dan memahami bahwa data saya akan digunakan puskesmas untuk keperluan pemeriksaan dan tindak lanjut kesehatan.</span>
        </label>
        @error('consent')
            <p class="mb-5 text-base font-bold text-[color:#C62828]">⚠ {{ $message }}</p>
        @enderror

        <div class="mt-6">
            <x-tombol-kirim>Lanjut</x-tombol-kirim>
        </div>
    </form>
@endsection
