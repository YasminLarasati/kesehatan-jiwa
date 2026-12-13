@extends('layouts.app')

@section('judul', 'Detail Hasil')
@section('lebar', 'max-w-4xl')

@section('content')
    @php
        $tombol = 'inline-flex items-center justify-center rounded-xl border-2 border-[color:var(--deep)] bg-[color:var(--soft)] px-4 py-2 text-base font-bold text-[color:var(--deep)] shadow-sm transition hover:bg-[color:var(--beige)]';
        $kartu = 'mb-5 rounded-2xl border border-[color:var(--beige)] bg-[color:var(--soft)] p-4 shadow-sm';
        $hasil = collect($detail['hasil'] ?? []);
        $sheetAktif = \App\Support\SheetHasil::aktif();
    @endphp

    <x-tombol-kembali :href="route('petugas.screening')" label="Kembali ke daftar" />

    @if (session('berhasil'))
        <div role="status" class="mb-4 rounded-xl border-2 border-[color:#5E8B6A] bg-[color:#EAF2E8] p-3 font-semibold text-[color:#2F5D3A]">{{ session('berhasil') }}</div>
    @endif
    @if (session('galat'))
        <div role="alert" class="mb-4 rounded-xl border-2 border-[color:#C62828] bg-[color:#FDECEA] p-3 font-semibold text-[color:#8E1B1B]">⚠ {{ session('galat') }}</div>
    @endif

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-[color:var(--deep)]">{{ $screening->nama_pengisi }}</h2>
            <p class="text-base">{{ $detail['formulir']['nama'] ?? '' }} &middot; {{ $screening->submitted_at->format('d/m/Y H:i') }}</p>
        </div>
        <x-lencana-status :status="$screening->status" />
    </div>

    @if ($screening->has_critical)
        <div role="alert" class="mb-5 rounded-2xl border-2 border-[color:#C62828] bg-[color:#FDECEA] p-4 text-[color:#8E1B1B]">
            <p class="text-lg font-bold">⚠ Menjawab pertanyaan kritis (soal no. {{ implode(', ', $detail['soal_kritis'] ?? []) }})</p>
            <p class="mt-1">Perlu penilaian risiko dan tindak lanjut segera.</p>
            @if ($screening->no_hp)
                <p class="mt-2 font-semibold">Hubungi: <a class="underline" href="tel:{{ $screening->no_hp }}">{{ $screening->no_hp }}</a></p>
            @else
                <p class="mt-2 font-semibold">Pengisi tidak mencantumkan nomor HP.</p>
            @endif
        </div>
    @endif

    {{-- Biodata --}}
    <div class="{{ $kartu }}">
        <h3 class="mb-3 text-xl font-bold text-[color:var(--deep)]">Biodata</h3>
        <dl class="grid gap-x-6 gap-y-3 md:grid-cols-2">
            <div><dt class="text-sm">Nama pengisi</dt><dd class="font-semibold">{{ $screening->nama_pengisi }}</dd></div>
            <div><dt class="text-sm">Tanggal lahir / usia</dt><dd class="font-semibold">{{ $screening->tanggal_lahir->format('d/m/Y') }} ({{ $screening->usia }} tahun)</dd></div>
            <div><dt class="text-sm">Peran</dt><dd class="font-semibold">{{ $screening->peranLabel() }}</dd></div>
            <div><dt class="text-sm">No. HP</dt><dd class="font-semibold">{{ $screening->no_hp ?: '-' }}</dd></div>
            <div class="md:col-span-2"><dt class="text-sm">Alamat</dt><dd class="font-semibold">{{ $screening->alamat }}</dd></div>
            @if ($screening->nama_anak)
                <div><dt class="text-sm">Nama anak</dt><dd class="font-semibold">{{ $screening->nama_anak }}</dd></div>
                <div><dt class="text-sm">Tanggal lahir / usia anak</dt><dd class="font-semibold">{{ $screening->tanggal_lahir_anak->format('d/m/Y') }} ({{ $screening->usia_anak }} tahun)</dd></div>
            @endif
            <div><dt class="text-sm">Persetujuan diberikan</dt><dd class="font-semibold">{{ $screening->consent_at->format('d/m/Y H:i') }}</dd></div>
        </dl>
    </div>

    {{-- Hasil --}}
    <div class="{{ $kartu }}">
        <h3 class="mb-3 text-xl font-bold text-[color:var(--deep)]">Hasil penilaian</h3>

        @forelse ($hasil as $h)
            <div class="mb-3 rounded-xl border border-[color:var(--beige)] p-3">
                <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                    <p class="font-bold">{{ $h['label'] }}: skor {{ \App\Models\Screening::formatSkor($h['skor']) }}@if ($h['kategori']) &middot; {{ $h['kategori'] }}@endif</p>
                    <x-lencana-status :status="$h['status']" />
                </div>
                <p>{{ $h['interpretasi'] }}</p>
                @if ($h['tatalaksana'])
                    <p class="mt-2 text-sm font-semibold">Tatalaksana</p>
                    <p class="whitespace-pre-line">{{ $h['tatalaksana'] }}</p>
                @endif
            </div>
        @empty
            <p>Belum ada aturan interpretasi untuk formulir ini. Skor total: {{ \App\Models\Screening::formatSkor($screening->total_score) }}.</p>
        @endforelse

        @if (! empty($detail['per_subskala']))
            <p class="mt-4 text-sm font-semibold">Skor per kelompok soal</p>
            <p>
                @foreach ($detail['per_subskala'] as $nama => $nilai)
                    <span class="mr-3 inline-block"><strong>{{ $nama }}</strong>: {{ \App\Models\Screening::formatSkor($nilai) }}</span>
                @endforeach
            </p>
            @if (! empty($detail['subskala_total']))
                <p class="mt-1 text-sm">Skor total menjumlahkan: {{ implode(', ', $detail['subskala_total']) }}.</p>
            @endif
        @endif
    </div>

    {{-- Jawaban --}}
    <div class="{{ $kartu }}">
        <h3 class="mb-3 text-xl font-bold text-[color:var(--deep)]">Jawaban per pertanyaan</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-base">
                <thead class="bg-[color:var(--beige)] text-[color:var(--deep)]">
                    <tr>
                        <th class="px-3 py-2">No</th>
                        <th class="px-3 py-2">Pertanyaan</th>
                        <th class="px-3 py-2">Jawaban</th>
                        <th class="px-3 py-2">Poin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[color:var(--beige)]">
                    @foreach ($jawaban as $j)
                        @php $kritisPositif = $j->pertanyaan->is_critical && (float) $j->points_awarded > 0; @endphp
                        <tr class="{{ $kritisPositif ? 'bg-[color:#FDECEA] font-semibold text-[color:#8E1B1B]' : '' }}">
                            <td class="px-3 py-2">{{ $j->pertanyaan->sort_order }}</td>
                            <td class="px-3 py-2">{{ $j->pertanyaan->pertanyaan_text }}@if ($j->pertanyaan->subskala) <span class="text-sm">({{ $j->pertanyaan->subskala }})</span>@endif</td>
                            <td class="px-3 py-2">{{ $j->pilihan->label }}@if ($kritisPositif) ⚠@endif</td>
                            <td class="px-3 py-2">{{ \App\Models\Screening::formatSkor($j->points_awarded) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Spreadsheet & tautan --}}
    <div class="{{ $kartu }}">
        <h3 class="mb-2 text-xl font-bold text-[color:var(--deep)]">Spreadsheet</h3>
        @if ($screening->sheet_dikirim_at)
            <p>Sudah masuk ke Spreadsheet pada {{ $screening->sheet_dikirim_at->format('d/m/Y H:i') }}.</p>
        @elseif ($sheetAktif)
            <p class="mb-3">Belum masuk ke Spreadsheet.@if ($screening->sheet_galat) Alasan terakhir: {{ $screening->sheet_galat }}@endif</p>
            <form method="POST" action="{{ route('petugas.kirim-ulang', $screening) }}">
                @csrf
                <button type="submit" class="{{ $tombol }}">Kirim ulang ke Spreadsheet</button>
            </form>
        @else
            <p>Pengiriman ke Spreadsheet belum diatur.</p>
        @endif
        <p class="mt-4"><a class="underline" href="{{ route('screening.hasil', $screening) }}" target="_blank" rel="noopener">Lihat tampilan hasil seperti yang dilihat warga</a></p>
    </div>
@endsection
