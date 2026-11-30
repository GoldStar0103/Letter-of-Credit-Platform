@extends('layouts.app')

@section('title', 'Categorias')

@section('content')
    <x-page-header title="Categorias">
        <x-slot:actions>
            <x-button href="{{ route('admin.categorias.create') }}">Nova categoria</x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($categorias->isEmpty())
        <x-empty-state>Nenhuma categoria cadastrada ainda.</x-empty-state>
    @else
        <x-card class="divide-y divide-slate-100">
            @foreach ($categorias as $categoria)
                <div class="flex items-center justify-between gap-3 px-5 py-3 transition-colors hover:bg-slate-50/70">
                    <span class="font-medium text-slate-900">{{ $categoria->nome }}</span>
                    <a href="{{ route('admin.categorias.edit', $categoria) }}" class="text-sm font-medium text-slate-700 hover:text-slate-900">Editar</a>
                </div>
            @endforeach
        </x-card>
    @endif
@endsection
