@props(['name' => 'password', 'label' => 'Password'])

@php
    $ada = $errors->has($name);
@endphp

{{-- Kolom password dengan tombol ikon mata untuk melihat / menyembunyikan isinya --}}
<div class="mb-5" x-data="{ lihat: false }">
    <label for="{{ $name }}" class="mb-2 block font-semibold text-[color:var(--deep)]">{{ $label }}</label>

    <div class="relative">
        <input id="{{ $name }}" name="{{ $name }}" type="password" :type="lihat ? 'text' : 'password'"
               {{ $attributes->merge(['class' => 'w-full rounded-xl border-2 bg-[color:var(--soft)] p-3 pr-14 focus:border-[color:var(--sage)] focus:outline-none ' . ($ada ? 'border-[color:#C62828]' : 'border-[color:var(--beige)]')]) }}>

        <button type="button" @click="lihat = !lihat"
                :aria-pressed="lihat ? 'true' : 'false'"
                :aria-label="lihat ? 'Sembunyikan password' : 'Tampilkan password'"
                class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-xl text-[color:var(--deep)] hover:bg-[color:var(--beige)] focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-[color:var(--sage)]">
            {{-- password tersembunyi: ikon mata terbuka (tekan untuk menampilkan) --}}
            <svg x-show="!lihat" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M1.5 12S5.5 5 12 5s10.5 7 10.5 7-4 7-10.5 7S1.5 12 1.5 12Z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>
            {{-- password terlihat: ikon mata dicoret (tekan untuk menyembunyikan) --}}
            <svg x-show="lihat" style="display: none" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M1.5 12S5.5 5 12 5s10.5 7 10.5 7-4 7-10.5 7S1.5 12 1.5 12Z"/>
                <circle cx="12" cy="12" r="3"/>
                <path d="M3 3l18 18"/>
            </svg>
        </button>
    </div>

    @error($name)
        <p class="mt-1 text-base font-semibold text-[color:#C62828]">⚠ {{ $message }}</p>
    @enderror
</div>
