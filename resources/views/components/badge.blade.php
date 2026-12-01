@props(['tone' => 'neutral'])

@php
    $tones = [
        'neutral' => 'bg-slate-100 text-slate-700',
        'blue' => 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/20',
        'green' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
        'amber' => 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20',
        'red' => 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20',
        'white' => 'bg-white/10 text-white ring-1 ring-inset ring-white/20',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium '.($tones[$tone] ?? $tones['neutral'])]) }}>
    {{ $slot }}
</span>
