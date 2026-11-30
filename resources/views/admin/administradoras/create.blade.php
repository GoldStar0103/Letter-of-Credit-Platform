@extends('layouts.app')

@section('title', 'Nova administradora')

@section('content')
    <div class="mx-auto max-w-lg">
        <x-page-header title="Nova administradora" />

        @if ($errors->any())
            <x-alert tone="error" class="mb-4">
                @foreach ($errors->all() as $erro)
                    <p>{{ $erro }}</p>
                @endforeach
            </x-alert>
        @endif

        <x-card class="p-6">
            <form method="POST" action="{{ route('admin.administradoras.store') }}" class="space-y-4">
                @csrf

                <x-field label="Nome" name="nome" :value="old('nome')" required autofocus />

                <x-field label="Link do documento de regras" name="regras_url" type="url" :value="old('regras_url')" />

                <x-field label="Caminho do logo (opcional)" name="logo_path" :value="old('logo_path')" />

                <x-field label="Taxa de transferência (%)" name="taxa_transferencia_pct" type="number" step="0.01" min="0" max="100" :value="old('taxa_transferencia_pct', '1.00')" required />

                <x-button type="submit" class="w-full">Criar</x-button>
            </form>
        </x-card>

        <p class="mt-4 text-xs text-slate-500">As regras de aceitação por subtipo (imóveis e veículos) ficam disponíveis depois, na tela de edição.</p>
    </div>
@endsection
