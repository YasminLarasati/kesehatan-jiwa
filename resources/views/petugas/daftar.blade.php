@extends('layouts.app')

@section('judul', 'Daftar Hasil Screening')
@section('lebar', 'max-w-6xl')

@section('content')
    @php
        $tombol = 'inline-flex items-center justify-center rounded-xl border-2 border-[color:var(--deep)] bg-[color:var(--soft)] px-4 py-2 text-base font-bold text-[color:var(--deep)] shadow-sm transition hover:bg-[color:var(--beige)]';
        $tombolUtama = 'inline-flex items-center justify-center rounded-xl border-2 border-[color:var(--deep)] bg-[color:var(--deep)] px-4 py-2 text-base font-bold text-[color:var(--soft)] shadow-sm transition hover:opacity-90';
        $isian = 'w-full rounded-xl border-2 border-[color:var(--beige)] bg-[color:var(--soft)] px-3 py-2 text-base focus:border-[color:var(--sage)] focus:outline-none';
        $sheetAktif = \App\Support\SheetHasil::aktif();
    @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-2xl font-bold text-[color:var(--deep)]">Daftar Hasil Screening</h2>
        <div class="flex flex-wrap gap-2">
            @if (config('puskesmas.sheet_hasil_link'))
                <a href="{{ config('puskesmas.sheet_hasil_link') }}" target="_blank" rel="noopener" class="{{ $tombolUtama }}">Buka Spreadsheet</a>
            @endif
            <a href="{{ route('petugas.ekspor', request()->query()) }}" class="{{ $tombol }}">Ekspor CSV</a>
            <form method="POST" action="{{ route('petugas.logout') }}">
                @csrf
                <button type="submit" class="{{ $tombol }}">Keluar</button>
            </form>
        </div>
    </div>

    @if (session('berhasil'))
        <div role="status" class="mb-4 rounded-xl border-2 border-[color:#5E8B6A] bg-[color:#EAF2E8] p-3 font-semibold text-[color:#2F5D3A]">{{ session('berhasil') }}</div>
    @endif
    @if (session('galat'))
        <div role="alert" class="mb-4 rounded-xl border-2 border-[color:#C62828] bg-[color:#FDECEA] p-3 font-semibold text-[color:#8E1B1B]">⚠ {{ session('galat') }}</div>
    @endif

    {{-- Ringkasan --}}
    <div class="mb-5 grid grid-cols-2 gap-3 md:grid-cols-5">
        @foreach ([
            ['Total hasil', $ringkasan['total'], false],
            ['Hari ini', $ringkasan['hari_ini'], false],
            ['Perlu pemeriksaan lanjutan', $ringkasan['rujukan'], false],
            ['Pertanyaan kritis', $ringkasan['kritis'], $ringkasan['kritis'] > 0],
            ['Belum masuk Spreadsheet', $ringkasan['belum_terkirim'], $sheetAktif && $ringkasan['belum_terkirim'] > 0],
        ] as [$label, $angka, $sorot])
            <div class="rounded-2xl border-2 p-3 {{ $sorot ? 'border-[color:#C62828] bg-[color:#FDECEA]' : 'border-[color:var(--beige)] bg-[color:var(--soft)]' }}">
                <p class="text-sm">{{ $label }}</p>
                <p class="text-2xl font-bold {{ $sorot ? 'text-[color:#8E1B1B]' : 'text-[color:var(--deep)]' }}">{{ $angka }}</p>
            </div>
        @endforeach
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('petugas.screening') }}"
          class="mb-5 rounded-2xl border border-[color:var(--beige)] bg-[color:var(--soft)] p-4 shadow-sm">
        <div class="grid gap-3 md:grid-cols-4">
            <div class="md:col-span-2">
                <label for="q" class="mb-1 block text-sm font-semibold text-[color:var(--deep)]">Cari nama pengisi / anak</label>
                <input id="q" name="q" value="{{ request('q') }}" class="{{ $isian }}" placeholder="Ketik sebagian nama">
            </div>
            <div>
                <label for="formulir" class="mb-1 block text-sm font-semibold text-[color:var(--deep)]">Formulir</label>
                <select id="formulir" name="formulir" class="{{ $isian }}">
                    <option value="">Semua</option>
                    @foreach ($daftarForm as $f)
                        <option value="{{ $f->kode_form }}" @selected(request('formulir') === $f->kode_form)>{{ $f->nama_form }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="mb-1 block text-sm font-semibold text-[color:var(--deep)]">Status</label>
                <select id="status" name="status" class="{{ $isian }}">
                    <option value="">Semua</option>
                    @foreach (\App\Models\Screening::STATUS_LABEL as $kode => $label)
                        <option value="{{ $kode }}" @selected(request('status') === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="periode" class="mb-1 block text-sm font-semibold text-[color:var(--deep)]">Periode</label>
                <select id="periode" name="periode" class="{{ $isian }}">
                    <option value="">Semua waktu</option>
                    @foreach ($periode as $kode => $label)
                        <option value="{{ $kode }}" @selected(request('periode') === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <label class="flex items-center gap-2 pt-6 text-base">
                <input type="checkbox" name="kritis" value="1" class="h-5 w-5 accent-[color:var(--deep)]" @checked(request()->boolean('kritis'))>
                Hanya pertanyaan kritis
            </label>
            @if ($sheetAktif)
                <label class="flex items-center gap-2 pt-6 text-base">
                    <input type="checkbox" name="belum_terkirim" value="1" class="h-5 w-5 accent-[color:var(--deep)]" @checked(request()->boolean('belum_terkirim'))>
                    Belum masuk Spreadsheet
                </label>
            @endif
            <div class="flex items-end gap-2 md:col-start-4">
                <button type="submit" class="{{ $tombolUtama }} w-full">Terapkan</button>
                <a href="{{ route('petugas.screening') }}" class="{{ $tombol }}">Atur ulang</a>
            </div>
        </div>
    </form>

    {{-- Tabel --}}
    <div class="overflow-x-auto rounded-2xl border border-[color:var(--beige)] bg-[color:var(--soft)] shadow-sm">
        <table class="min-w-full text-left text-base">
            <thead class="bg-[color:var(--beige)] text-[color:var(--deep)]">
                <tr>
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Usia</th>
                    <th class="px-4 py-3">Formulir</th>
                    <th class="px-4 py-3">Skor</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[color:var(--beige)]">
                @forelse ($daftar as $s)
                    <tr class="{{ $s->has_critical ? 'bg-[color:#FDECEA]' : '' }}">
                        <td class="whitespace-nowrap px-4 py-3">{{ $s->submitted_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            <p class="font-semibold">{{ $s->nama_pengisi }}</p>
                            @if ($s->nama_anak)
                                <p class="text-sm">Anak: {{ $s->nama_anak }}</p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            {{ $s->usia }} th
                            @if ($s->usia_anak !== null)
                                <span class="block text-sm">anak {{ $s->usia_anak }} th</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $s->score_details['formulir']['nama'] ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $s->ringkasSkor() }}</td>
                        <td class="px-4 py-3">
                            <x-lencana-status :status="$s->status" />
                            @if ($s->has_critical)
                                <p class="mt-1 text-sm font-bold text-[color:#C62828]">⚠ Pertanyaan kritis</p>
                            @endif
                            @if ($sheetAktif && ! $s->sheet_dikirim_at)
                                <p class="mt-1 text-sm">Belum masuk Spreadsheet</p>
                            @endif
                        </td>
                        <td class="px-4 py-3"><a href="{{ route('petugas.detail', $s) }}" class="{{ $tombol }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center">Belum ada hasil yang cocok dengan filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-base">Menampilkan {{ $daftar->firstItem() ?? 0 }} sampai {{ $daftar->lastItem() ?? 0 }} dari {{ $daftar->total() }} hasil</p>
        <div class="flex gap-2">
            @if ($daftar->previousPageUrl())
                <a href="{{ $daftar->previousPageUrl() }}" class="{{ $tombol }}">← Sebelumnya</a>
            @endif
            @if ($daftar->nextPageUrl())
                <a href="{{ $daftar->nextPageUrl() }}" class="{{ $tombol }}">Berikutnya →</a>
            @endif
        </div>
    </div>
@endsection
