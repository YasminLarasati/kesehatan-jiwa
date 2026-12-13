@props(['status'])

@php
    $kelas = [
        'normal'          => 'border-[color:#5E8B6A] bg-[color:#EAF2E8] text-[color:#2F5D3A]',
        'perlu_perhatian' => 'border-[color:#D9A400] bg-[color:#FFF4D6] text-[color:#5C4400]',
        'perlu_rujukan'   => 'border-[color:#C62828] bg-[color:#FDECEA] text-[color:#8E1B1B]',
    ][$status] ?? 'border-[color:var(--sage)] bg-[color:var(--beige)] text-[color:var(--teks)]';
@endphp

<span class="inline-block rounded-full border-2 px-3 py-0.5 text-sm font-bold {{ $kelas }}">
    {{ \App\Models\Screening::STATUS_LABEL[$status] ?? 'Belum ada status' }}
</span>
