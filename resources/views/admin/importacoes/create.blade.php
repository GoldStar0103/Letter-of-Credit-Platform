@extends('layouts.app')

@section('title', 'Importar cartas')

@section('content')
    <div class="mx-auto max-w-xl">
    <h1 class="mb-6 text-2xl font-semibold">Importar cartas da semana</h1>

    <p class="mb-6 text-sm text-gray-600">
        Suba a planilha (.xlsx) com as cartas disponíveis desta semana. Isso substitui
        todas as cartas que ainda estão "disponível" — cartas já reservadas ou vendidas
        não são afetadas.
    </p>

    @if ($errors->any())
        <div class="mb-4 rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
            @foreach ($errors->all() as $erro)
                <p>{{ $erro }}</p>
            @endforeach
        </div>
    @endif

    @if (session('status'))
        <pre class="mb-6 overflow-x-auto rounded-md border border-gray-300 bg-white px-4 py-3 text-sm whitespace-pre-wrap">{{ session('status') }}</pre>
    @endif

    <form method="POST" action="{{ route('admin.importacoes.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf

        <div>
            <label for="arquivo" class="block text-sm font-medium text-gray-700">Planilha (.xlsx)</label>
            <input id="arquivo" type="file" name="arquivo" accept=".xlsx,.xls" required
                class="mt-1 block w-full text-sm text-gray-700">
        </div>

        <label class="flex items-center gap-2 text-sm text-gray-600">
            <input type="checkbox" name="dry_run" value="1">
            Simular (mostra o resumo sem gravar nada)
        </label>

        <button type="submit" class="w-full rounded-md bg-gray-900 px-4 py-2 text-white hover:bg-gray-800">
            Importar
        </button>
    </form>
    </div>
@endsection
