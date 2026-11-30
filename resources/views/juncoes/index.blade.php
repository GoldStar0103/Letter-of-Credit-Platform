@extends('layouts.app')

@section('title', 'Junções de cartas')

@section('content')
    <h1 class="mb-2 text-2xl font-semibold">Junções de cartas</h1>
    <p class="mb-6 text-sm text-gray-600">Combine duas ou mais cartas disponíveis da mesma categoria e administradora para somar o crédito.</p>

    <h2 class="mb-3 text-lg font-medium">Montar uma junção</h2>

    @if ($cartasDisponiveis->isEmpty())
        <p class="mb-8 rounded-md border border-gray-200 bg-white p-6 text-sm text-gray-600">Nenhuma carta disponível para combinar agora.</p>
    @else
        <form method="POST" action="{{ route('juncoes.store') }}" class="mb-8 rounded-md border border-gray-200 bg-white p-4">
            @csrf

            @if ($errors->any())
                <div class="mb-4 rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
                    @foreach ($errors->all() as $erro)
                        <p>{{ $erro }}</p>
                    @endforeach
                </div>
            @endif

            <div class="max-h-80 overflow-y-auto rounded-md border border-gray-200">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">
                        <tr>
                            <th class="px-4 py-2"></th>
                            <th class="px-4 py-2">Código</th>
                            <th class="px-4 py-2">Categoria</th>
                            <th class="px-4 py-2">Administradora</th>
                            <th class="px-4 py-2">Crédito</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($cartasDisponiveis as $carta)
                            <tr>
                                <td class="px-4 py-2">
                                    <input type="checkbox" name="carta_ids[]" value="{{ $carta->id }}" @checked(collect(old('carta_ids', []))->contains($carta->id))>
                                </td>
                                <td class="px-4 py-2 font-medium text-gray-900">{{ $carta->codigo }}</td>
                                <td class="px-4 py-2">{{ $carta->categoria?->nome }}</td>
                                <td class="px-4 py-2">{{ $carta->administradora?->nome }}</td>
                                <td class="px-4 py-2">R$ {{ number_format($carta->credito, 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <button type="submit" class="mt-4 rounded-md bg-gray-900 px-4 py-2 text-sm text-white hover:bg-gray-800">Criar junção</button>
            <p class="mt-2 text-xs text-gray-500">Selecione ao menos duas cartas da mesma categoria e administradora.</p>
        </form>
    @endif

    <h2 class="mb-3 text-lg font-medium">Junções disponíveis</h2>

    @if ($juncoes->isEmpty())
        <p class="rounded-md border border-gray-200 bg-white p-6 text-sm text-gray-600">Nenhuma junção criada ainda.</p>
    @else
        <div class="space-y-3">
            @foreach ($juncoes as $juncao)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-gray-200 bg-white p-4">
                    <div>
                        <p class="font-medium text-gray-900">{{ $juncao->categoria?->nome }} — {{ $juncao->administradora?->nome }}</p>
                        <p class="text-sm text-gray-600">Cartas: {{ $juncao->cartas->pluck('codigo')->implode(', ') }}</p>
                        <p class="text-sm text-gray-600">
                            Crédito total: R$ {{ number_format($juncao->cartas->sum('credito'), 2, ',', '.') }} ·
                            Entrada total: R$ {{ number_format($juncao->cartas->sum('entrada'), 2, ',', '.') }}
                        </p>
                    </div>

                    @auth
                        <div>
                            <form method="POST" action="{{ route('reservas.store') }}" class="flex items-center gap-1">
                                @csrf
                                <input type="hidden" name="tipo" value="juncao">
                                <input type="hidden" name="id" value="{{ $juncao->id }}">
                                <input type="number" name="comissao_pct" min="0" max="5" step="0.01"
                                    value="{{ auth()->user()->comissao_padrao ?? 0 }}"
                                    class="w-16 rounded-md border border-gray-300 px-2 py-1 text-xs" aria-label="Comissão (%)">
                                <button type="submit" class="rounded-md bg-gray-900 px-3 py-1 text-xs text-white hover:bg-gray-800">Reservar</button>
                            </form>
                            <form method="GET" action="{{ route('fichas.mostrar') }}" target="_blank" class="mt-1 flex items-center gap-1">
                                <input type="hidden" name="tipo" value="juncao">
                                <input type="hidden" name="id" value="{{ $juncao->id }}">
                                <input type="number" name="comissao_pct" min="0" max="5" step="0.01"
                                    value="{{ auth()->user()->comissao_padrao ?? 0 }}"
                                    class="w-16 rounded-md border border-gray-300 px-2 py-1 text-xs" aria-label="Comissão (%)">
                                <button type="submit" class="rounded-md border border-gray-300 px-3 py-1 text-xs text-gray-700 hover:bg-gray-50">Gerar ficha PDF</button>
                            </form>
                        </div>
                    @endauth
                </div>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $juncoes->withQueryString()->links() }}
        </div>
    @endif
@endsection
