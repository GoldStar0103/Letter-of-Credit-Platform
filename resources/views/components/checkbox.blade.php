@props(['name'])

<label class="flex items-center gap-2 text-sm text-slate-600">
    <input type="checkbox" name="{{ $name }}" {{ $attributes->merge(['class' => 'h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-2 focus:ring-slate-900/20']) }}>
    {{ $slot }}
</label>
