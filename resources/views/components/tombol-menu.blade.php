@props(['href' => '#', 'judul', 'deskripsi' => null, 'warna' => 'lembut'])

@php
    // 'utama'  = hijau tua (pilihan utama)
    // 'lembut' = card putih berbingkai sage (pilihan biasa)
    // Kelas Tailwind ditulis lengkap (tidak boleh disusun dari potongan teks).
    if ($warna === 'utama') {
        $kelas = 'bg-[color:var(--deep)] border-[color:var(--deep)] text-[color:var(--soft)] hover:opacity-90';
        $kelasDeskripsi = 'text-[color:var(--beige)]';
    } else {
        $kelas = 'bg-[color:var(--soft)] border-[color:var(--sage)] text-[color:var(--deep)] hover:bg-[color:var(--beige)]';
        $kelasDeskripsi = 'text-[color:var(--teks)]';
    }
@endphp

<a href="{{ $href }}"
   {{ $attributes->merge(['class' => "block rounded-2xl border-2 p-5 shadow-sm transition active:scale-[0.98] $kelas"]) }}>
    <span class="block text-xl font-bold">{{ $judul }}</span>
    @if ($deskripsi)
        <span class="mt-1 block text-base {{ $kelasDeskripsi }}">{{ $deskripsi }}</span>
    @endif
</a>
