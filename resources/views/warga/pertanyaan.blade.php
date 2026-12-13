@extends('layouts.app')

@section('judul', $formulir->nama_form)

@section('content')
    @php
        $persen = $totalPertanyaan > 0 ? round($terjawab / $totalPertanyaan * 100) : 0;
        // Pertanyaan pertama yang belum dijawab di halaman ini (untuk digulir otomatis)
        $idGalatPertama = $pertanyaanHalaman->first(fn ($p) => $errors->has("jawaban.{$p->id}"))?->id;
    @endphp

    <h2 class="mb-1 text-2xl font-bold text-[color:var(--deep)]">{{ $formulir->nama_form }}</h2>
    <p class="mb-5 text-base">
        @if ($anak)
            Mengisi untuk: <strong>{{ $anak['nama_anak'] }}</strong> ({{ $anak['usia_anak'] }} tahun)
        @else
            Diisi oleh: <strong>{{ $pengisi['nama_pengisi'] }}</strong>
        @endif
    </p>

    {{-- Petunjuk pengisian: tampil penuh di halaman 1, lipat di halaman berikutnya --}}
    @if ($formulir->petunjuk)
        @if ($halaman === 1)
            <div class="mb-6 rounded-2xl border-2 border-[color:var(--sage)] bg-[color:var(--beige)] p-4">
                <p class="mb-1 font-bold text-[color:var(--deep)]">Petunjuk pengisian</p>
                <p class="whitespace-pre-line">{{ $formulir->petunjuk }}</p>
            </div>
        @else
            <details class="mb-6 rounded-2xl border-2 border-[color:var(--beige)] bg-[color:var(--soft)] p-4">
                <summary class="cursor-pointer font-semibold text-[color:var(--deep)]">Lihat petunjuk pengisian</summary>
                <p class="mt-2 whitespace-pre-line">{{ $formulir->petunjuk }}</p>
            </details>
        @endif
    @endif

    {{-- Progress --}}
    <div class="mb-6">
        <div class="mb-2 flex items-center justify-between text-base">
            <span class="font-semibold text-[color:var(--deep)]">Halaman {{ $halaman }} dari {{ $totalHalaman }}</span>
            <span>{{ $terjawab }} dari {{ $totalPertanyaan }} terjawab</span>
        </div>
        <div class="h-4 w-full overflow-hidden rounded-full bg-[color:var(--beige)]"
             role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $persen }}">
            <div class="h-full rounded-full bg-[color:var(--deep)] transition-all" style="width: {{ $persen }}%"></div>
        </div>
    </div>

    @if ($errors->any() || session('peringatan'))
        <div role="alert" class="mb-5 rounded-2xl border-2 border-[color:#C62828] bg-[color:#FDECEA] p-4 font-semibold text-[color:#C62828]">
            ⚠ {{ session('peringatan') ?? 'Masih ada pertanyaan yang belum dijawab. Silakan lengkapi yang ditandai merah.' }}
        </div>
    @endif

    <form method="POST" action="{{ route('screening.pertanyaan.simpan', $halaman) }}" novalidate>
        @csrf

        @foreach ($pertanyaanHalaman as $p)
            @php
                $id       = $p->id;
                $ada      = $errors->has("jawaban.$id");
                $terpilih = (int) old("jawaban.$id", $jawaban[$id] ?? 0);
                // Pertanyaan kritis: pesan bantuan langsung muncul bila dipilih jawaban yang berpoin > 0.
                // (Hanya penanda ya/tidak yang dikirim ke browser, bukan nilai poinnya.)
                $kritisAwal = $p->is_critical
                    && $p->pilihan->contains(fn ($o) => $o->id === $terpilih && (float) $o->points > 0);
            @endphp

            <div @if ($idGalatPertama === $id) id="galat-pertama" @endif
                 @if ($p->is_critical) x-data="{ kritis: {{ $kritisAwal ? 'true' : 'false' }} }" @endif
                 role="radiogroup" aria-labelledby="q-{{ $id }}"
                 class="mb-5 rounded-2xl border-2 p-4 {{ $ada ? 'border-[color:#C62828] bg-[color:#FDECEA]' : 'border-[color:var(--beige)] bg-[color:var(--soft)]' }}">

                <p id="q-{{ $id }}" class="mb-3 text-lg font-semibold text-[color:var(--deep)]">
                    {{ $p->sort_order }}. {{ $p->pertanyaan_text }}
                </p>

                <div class="space-y-2">
                    @foreach ($p->pilihan as $o)
                        <label class="block cursor-pointer">
                            <input type="radio" name="jawaban[{{ $id }}]" value="{{ $o->id }}"
                                   class="peer sr-only" @checked($terpilih === $o->id)
                                   @if ($p->is_critical) @change="kritis = {{ (float) $o->points > 0 ? 'true' : 'false' }}" @endif>
                            <span class="block rounded-xl border-2 border-[color:var(--sage)] bg-[color:var(--soft)] px-4 py-3 text-lg transition
                                         peer-checked:border-[color:var(--deep)] peer-checked:bg-[color:var(--deep)] peer-checked:font-bold peer-checked:text-[color:var(--soft)]
                                         peer-focus-visible:ring-4 peer-focus-visible:ring-[color:var(--sage)]">
                                {{ $o->label }}
                            </span>
                        </label>
                    @endforeach
                </div>

                @if ($p->is_critical)
                    <div x-show="kritis" style="display: none" role="alert"
                         class="mt-4 rounded-xl border-2 border-[color:#C62828] bg-[color:#FDECEA] p-3 font-semibold text-[color:#8E1B1B]">
                        ⚠ {{ $formulir->pesanKritis() }}
                        @if (config('puskesmas.kontak'))
                            <span class="mt-1 block">Kontak puskesmas: {{ config('puskesmas.kontak') }}</span>
                        @endif
                    </div>
                @endif

                @if ($ada)
                    <p class="mt-3 font-bold text-[color:#C62828]">⚠ {{ $errors->first("jawaban.$id") }}</p>
                @endif
            </div>
        @endforeach

        {{-- Tombol "Lanjut" sengaja ditaruh pertama di HTML agar menjadi tombol bawaan saat tekan Enter;
             tampilannya tetap di sebelah kanan lewat order. --}}
        <div class="mt-8 grid grid-cols-2 gap-3">
            <x-tombol-kirim name="aksi" value="lanjut" class="order-2">
                {{ $halaman < $totalHalaman ? 'Lanjut →' : 'Selesai' }}
            </x-tombol-kirim>
            <x-tombol-kirim varian="lembut" name="aksi" value="kembali" class="order-1">← Kembali</x-tombol-kirim>
        </div>
    </form>

    <script>
        document.getElementById('galat-pertama')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    </script>
@endsection
