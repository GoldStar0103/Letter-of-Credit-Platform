@props(['tone' => 'error'])

@php
    $tones = [
        'error' => 'border-red-200 bg-red-50 text-red-800',
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-lg border px-4 py-3 text-sm '.($tones[$tone] ?? $tones['error'])]) }}>
    {{ $slot }}
</div>
