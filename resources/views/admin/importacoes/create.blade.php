@extends('layouts.app')

@section('title', 'Importar cartas')

@section('content')
    <div class="mx-auto max-w-xl">
        <x-page-header title="Importar cartas da semana" subtitle='Suba a planilha (.xlsx) com as cartas disponíveis desta semana. Isso substitui todas as cartas que ainda estão "disponível" — cartas já reservadas ou vendidas não são afetadas.' />

        @if ($errors->any())
            <x-alert tone="error" class="mb-4">
                @foreach ($errors->all() as $erro)
                    <p>{{ $erro }}</p>
                @endforeach
            </x-alert>
        @endif

        @if (session('resumo_importacao'))
            <pre class="mb-6 overflow-x-auto rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm whitespace-pre-wrap shadow-sm">{{ session('resumo_importacao') }}</pre>
        @endif

        <x-card class="p-6">
            <form method="POST" action="{{ route('admin.importacoes.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div>
                    <x-input-label for="arquivo">Planilha (.xlsx)</x-input-label>
                    <input id="arquivo" type="file" name="arquivo" accept=".xlsx,.xls" required
                        class="mt-1 block w-full text-sm text-slate-700 file:mr-4 file:rounded-lg file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-sm file:font-medium file:text-white hover:file:bg-slate-800">
                </div>

                <x-checkbox name="dry_run" value="1">Simular (mostra o resumo sem gravar nada)</x-checkbox>

                <x-button type="submit" class="w-full">Importar</x-button>
            </form>
        </x-card>
    </div>
@endsection
