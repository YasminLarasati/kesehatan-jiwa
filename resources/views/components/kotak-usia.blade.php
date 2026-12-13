@props(['label' => 'Usia (terisi otomatis)'])

{{-- Dipakai di dalam elemen x-data="usiaOtomatis(...)" --}}
<div class="mb-5 rounded-xl border-2 border-[color:var(--sage)] bg-[color:var(--beige)] px-4 py-3">
    <p class="text-sm text-[color:var(--teks)]">{{ $label }}</p>
    <p class="text-2xl font-bold text-[color:var(--deep)]" x-text="usia"></p>
</div>
