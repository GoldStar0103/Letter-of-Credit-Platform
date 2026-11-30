@extends('layouts.app')

@section('title', 'Categorias')

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Categorias</h1>
        <a href="{{ route('admin.categorias.create') }}" class="rounded-md bg-gray-900 px-4 py-2 text-sm text-white hover:bg-gray-800">Nova categoria</a>
    </div>

    @if ($categorias->isEmpty())
        <p class="rounded-md border border-gray-200 bg-white p-6 text-sm text-gray-600">Nenhuma categoria cadastrada ainda.</p>
    @else
        <ul class="divide-y divide-gray-200 rounded-md border border-gray-200 bg-white">
            @foreach ($categorias as $categoria)
                <li class="flex items-center justify-between px-4 py-3">
                    <span class="font-medium text-gray-900">{{ $categoria->nome }}</span>
                    <a href="{{ route('admin.categorias.edit', $categoria) }}" class="text-sm text-gray-700 underline hover:text-gray-900">Editar</a>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
