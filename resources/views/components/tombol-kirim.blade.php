@props(['varian' => 'utama'])

@php
    // 'utama'  = hijau tua; 'lembut' = putih berbingkai sage (untuk tombol Kembali)
    $kelas = $varian === 'lembut'
        ? 'border-[color:var(--sage)] bg-[color:var(--soft)] text-[color:var(--deep)] hover:bg-[color:var(--beige)]'
        : 'border-[color:var(--deep)] bg-[color:var(--deep)] text-[color:var(--soft)] hover:opacity-90';
@endphp

<button type="submit"
        {{ $attributes->merge(['class' => "w-full rounded-2xl border-2 px-5 py-4 text-xl font-bold shadow-sm transition active:scale-[0.98] $kelas"]) }}>
    {{ $slot }}
</button>
