@extends('layouts.app')

@section('title', 'Editar categoria')

@section('content')
    <div class="mx-auto max-w-sm">
        <x-page-header title="Editar categoria" />

        @if ($errors->any())
            <x-alert tone="error" class="mb-4">
                @foreach ($errors->all() as $erro)
                    <p>{{ $erro }}</p>
                @endforeach
            </x-alert>
        @endif

        <x-card class="p-6">
            <form method="POST" action="{{ route('admin.categorias.update', $categoria) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <x-field label="Nome" name="nome" :value="old('nome', $categoria->nome)" required autofocus />

                <x-button type="submit" class="w-full">Salvar</x-button>
            </form>
        </x-card>
    </div>
@endsection
