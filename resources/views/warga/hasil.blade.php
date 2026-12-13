@extends('layouts.app')

@section('judul', 'Hasil Screening')

@section('content')
    @php
        // Warna kotak menurut status (hijau / kuning / merah)
        $gaya = [
            'normal'          => ['kotak' => 'border-[color:#5E8B6A] bg-[color:#EAF2E8] text-[color:var(--deep)]', 'lencana' => 'bg-[color:#5E8B6A] text-[color:#FFFFFF]'],
            'perlu_perhatian' => ['kotak' => 'border-[color:#D9A400] bg-[color:#FFF4D6] text-[color:#5C4400]',     'lencana' => 'bg-[color:#8A6400] text-[color:#FFFFFF]'],
            'perlu_rujukan'   => ['kotak' => 'border-[color:#C62828] bg-[color:#FDECEA] text-[color:#8E1B1B]',     'lencana' => 'bg-[color:#C62828] text-[color:#FFFFFF]'],
        ];
        $fmt = fn ($x) => fmod((float) $x, 1) == 0
            ? (string) (int) $x
            : rtrim(rtrim(number_format((float) $x, 2, ',', '.'), '0'), ',');

        $hasil     = collect($detail['hasil'] ?? []);
        $perhatian = $hasil->where('status', '!=', 'normal')->values();
        $normal    = $hasil->where('status', 'normal')->values();
        $status    = $screening->status;
        $gayaUtama = $gaya[$status] ?? null;
        $semuaNormal = $perhatian->isEmpty();
    @endphp

    <h2 class="mb-1 text-2xl font-bold text-[color:var(--deep)]">Hasil Screening</h2>
    <p class="mb-5 text-base">{{ $detail['formulir']['nama'] ?? '' }} &middot; {{ $screening->submitted_at->format('d/m/Y H:i') }}</p>

    {{-- Pesan bantuan segera (pertanyaan kritis) --}}
    @if (! empty($detail['pesan_kritis']))
        <div role="alert" class="mb-5 rounded-2xl border-2 border-[color:#C62828] bg-[color:#FDECEA] p-4 text-[color:#8E1B1B]">
            <p class="mb-1 text-lg font-bold">⚠ Mohon perhatian</p>
            <p class="font-semibold">{{ $detail['pesan_kritis'] }}</p>
            @if (config('puskesmas.kontak'))
                <p class="mt-2 font-semibold">Kontak puskesmas: {{ config('puskesmas.kontak') }}</p>
            @endif
        </div>
    @endif

    {{-- Identitas --}}
    <div class="mb-5 rounded-2xl border border-[color:var(--beige)] bg-[color:var(--soft)] p-4 shadow-sm">
        <p class="text-sm">Diisi oleh</p>
        <p class="text-lg font-bold text-[color:var(--deep)]">{{ $screening->nama_pengisi }} ({{ $screening->usia }} tahun)</p>
        @if ($screening->nama_anak)
            <p class="mt-3 text-sm">Anak yang dinilai</p>
            <p class="text-lg font-bold text-[color:var(--deep)]">{{ $screening->nama_anak }} ({{ $screening->usia_anak }} tahun)</p>
        @endif
    </div>

    {{-- Ringkasan status --}}
    @if ($gayaUtama)
        <div class="mb-5 rounded-2xl border-2 p-4 {{ $gayaUtama['kotak'] }}">
            <p class="text-sm">Ringkasan hasil</p>
            <p class="text-xl font-bold">{{ \App\Models\Screening::STATUS_LABEL[$status] ?? '' }}</p>
        </div>
    @endif

    {{-- Rincian --}}
    @if ($hasil->isEmpty())
        <div class="mb-5 rounded-2xl border-2 border-[color:var(--beige)] bg-[color:var(--soft)] p-4">
            <p>Jawaban Anda sudah tersimpan. Penjelasan hasil belum tersedia untuk formulir ini, silakan hubungi petugas puskesmas.</p>
        </div>
    @elseif ($semuaNormal && $hasil->count() > 1)
        {{-- Beberapa kelompok, semuanya di bawah ambang batas: satu kartu gabungan --}}
        <div class="mb-5 rounded-2xl border-2 p-4 {{ $gaya['normal']['kotak'] }}">
            <ul class="mb-3 space-y-1">
                @foreach ($hasil as $h)
                    <li><strong>{{ $h['label'] }}</strong>: skor {{ $fmt($h['skor']) }}@if ($h['kategori']) ({{ $h['kategori'] }})@endif</li>
                @endforeach
            </ul>
            <p class="mb-1 font-semibold">Saran</p>
            <p class="whitespace-pre-line">{{ $hasil->pluck('tatalaksana')->filter()->unique()->implode("\n\n") }}</p>
        </div>
    @else
        @foreach ($semuaNormal ? $hasil : $perhatian as $h)
            @php $g = $gaya[$h['status']] ?? $gaya['normal']; @endphp
            <div class="mb-4 rounded-2xl border-2 p-4 {{ $g['kotak'] }}">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xl font-bold">{{ $h['label'] }}</p>
                    <span class="rounded-full px-3 py-1 text-base font-bold {{ $g['lencana'] }}">Skor {{ $fmt($h['skor']) }}</span>
                </div>
                @if ($h['kategori'])
                    <p class="mb-2 font-semibold">{{ $h['kategori'] }}</p>
                @endif
                <p class="mb-3">{{ $h['interpretasi'] }}</p>
                @if ($h['tatalaksana'])
                    <p class="mb-1 font-semibold">Saran tindak lanjut</p>
                    <p class="whitespace-pre-line">{{ $h['tatalaksana'] }}</p>
                @endif
            </div>
        @endforeach

        @if ($perhatian->isNotEmpty() && $normal->isNotEmpty())
            <p class="mb-5 text-base">Kelompok lain berada di bawah ambang batas: {{ $normal->pluck('label')->implode(', ') }}.</p>
        @endif
    @endif

    <p class="mb-6 text-base">Hasil screening ini bukan diagnosis. Untuk penjelasan lebih lanjut, silakan temui petugas puskesmas.</p>

    <div class="grid grid-cols-1 gap-3 print:hidden">
        <button type="button" onclick="window.print()"
                class="w-full rounded-2xl border-2 border-[color:var(--sage)] bg-[color:var(--soft)] px-5 py-4 text-xl font-bold text-[color:var(--deep)] shadow-sm transition hover:bg-[color:var(--beige)] active:scale-[0.98]">
            Cetak / simpan sebagai PDF
        </button>
        <a href="{{ route('warga.menu') }}"
           class="block w-full rounded-2xl border-2 border-[color:var(--deep)] bg-[color:var(--deep)] px-5 py-4 text-center text-xl font-bold text-[color:var(--soft)] shadow-sm transition hover:opacity-90 active:scale-[0.98]">
            Kembali ke menu
        </a>
    </div>
@endsection
