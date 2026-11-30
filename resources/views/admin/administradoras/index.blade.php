@extends('layouts.app')

@section('title', 'Administradoras')

@section('content')
    <x-page-header title="Administradoras">
        <x-slot:actions>
            <x-button href="{{ route('admin.administradoras.create') }}">Nova administradora</x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($administradoras->isEmpty())
        <x-empty-state>Nenhuma administradora cadastrada ainda.</x-empty-state>
    @else
        <x-card class="divide-y divide-slate-100">
            @foreach ($administradoras as $administradora)
                <div class="flex items-center justify-between gap-3 px-5 py-3 transition-colors hover:bg-slate-50/70">
                    <span class="font-medium text-slate-900">{{ $administradora->nome }}</span>
                    <a href="{{ route('admin.administradoras.edit', $administradora) }}" class="text-sm font-medium text-slate-700 hover:text-slate-900">Editar</a>
                </div>
            @endforeach
        </x-card>
    @endif
@endsection
