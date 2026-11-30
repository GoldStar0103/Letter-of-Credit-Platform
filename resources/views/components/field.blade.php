@props(['label', 'name', 'type' => 'text', 'hint' => null])

<div>
    <x-input-label :for="$name">{{ $label }}</x-input-label>
    <x-text-input :id="$name" :name="$name" :type="$type" {{ $attributes->merge(['class' => 'mt-1']) }} />
    @if ($hint)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif
</div>
