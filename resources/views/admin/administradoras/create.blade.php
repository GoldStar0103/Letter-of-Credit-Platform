@extends('layouts.app')

@section('title', 'Nova administradora')

@section('content')
    <div class="mx-auto max-w-lg">
        <h1 class="mb-6 text-2xl font-semibold">Nova administradora</h1>

        @if ($errors->any())
            <div class="mb-4 rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
                @foreach ($errors->all() as $erro)
                    <p>{{ $erro }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.administradoras.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="nome" class="block text-sm font-medium text-gray-700">Nome</label>
                <input id="nome" type="text" name="nome" value="{{ old('nome') }}" required autofocus
                    class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-400 focus:outline-none">
            </div>

            <div>
                <label for="regras_url" class="block text-sm font-medium text-gray-700">Link do documento de regras</label>
                <input id="regras_url" type="url" name="regras_url" value="{{ old('regras_url') }}"
                    class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-400 focus:outline-none">
            </div>

            <div>
                <label for="logo_path" class="block text-sm font-medium text-gray-700">Caminho do logo (opcional)</label>
                <input id="logo_path" type="text" name="logo_path" value="{{ old('logo_path') }}"
                    class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-400 focus:outline-none">
            </div>

            <div>
                <label for="taxa_transferencia_pct" class="block text-sm font-medium text-gray-700">Taxa de transferência (%)</label>
                <input id="taxa_transferencia_pct" type="number" step="0.01" min="0" max="100" name="taxa_transferencia_pct" value="{{ old('taxa_transferencia_pct', '1.00') }}" required
                    class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-400 focus:outline-none">
            </div>

            <button type="submit" class="w-full rounded-md bg-gray-900 px-4 py-2 text-white hover:bg-gray-800">
                Criar
            </button>
        </form>

        <p class="mt-4 text-xs text-gray-500">As regras de aceitação por subtipo (imóveis e veículos) ficam disponíveis depois, na tela de edição.</p>
    </div>
@endsection
