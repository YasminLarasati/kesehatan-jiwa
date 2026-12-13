@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])

@php
    $kelas = 'w-full rounded-xl border-2 bg-[color:var(--soft)] p-3 focus:border-[color:var(--sage)] focus:outline-none '
        . ($errors->has($name) ? 'border-[color:#C62828]' : 'border-[color:var(--beige)]');
@endphp

<div class="mb-5">
    <label for="{{ $name }}" class="mb-2 block font-semibold text-[color:var(--deep)]">{{ $label }}</label>

    @if ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" rows="3"
                  {{ $attributes->merge(['class' => $kelas]) }}>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}"
               {{ $attributes->merge(['class' => $kelas]) }}>
    @endif

    @if ($hint)
        <p class="mt-1 text-sm">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="mt-1 text-base font-semibold text-[color:#C62828]">⚠ {{ $message }}</p>
    @enderror
</div>
