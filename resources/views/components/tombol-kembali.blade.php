@props(['href' => '#', 'label' => 'Kembali'])

<a href="{{ $href }}"
   {{ $attributes->merge(['class' => 'mb-5 inline-flex items-center gap-2 rounded-xl border-2 border-[color:var(--deep)] bg-[color:var(--soft)] px-4 py-2.5 text-lg font-bold text-[color:var(--deep)] shadow-sm transition hover:bg-[color:var(--beige)] active:scale-95']) }}>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" class="h-5 w-5" aria-hidden="true">
        <path d="M12 4 6 10l6 6" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
    {{ $label }}
</a>
