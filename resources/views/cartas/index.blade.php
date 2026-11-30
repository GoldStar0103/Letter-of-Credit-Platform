@extends('layouts.app')

@section('title', 'Catálogo de cartas contempladas')

@php
    $colunasOrdenacao = [
        'credito' => 'Crédito',
        'entrada' => 'Entrada',
        'saldo_devedor' => 'Saldo devedor',
        'parcela' => 'Parcela',
    ];
@endphp

@section('content')
    <h1 class="mb-6 text-2xl font-semibold">Catálogo de cartas contempladas</h1>

    <form method="GET" action="{{ route('cartas.index') }}" class="mb-6 grid grid-cols-1 gap-4 rounded-md border border-gray-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
        <div>
            <label for="categoria_id" class="block text-sm font-medium text-gray-700">Categoria</label>
            <select id="categoria_id" name="categoria_id" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                <option value="">Todas</option>
                @foreach ($categorias as $categoria)
                    <option value="{{ $categoria->id }}" @selected((string) request('categoria_id') === (string) $categoria->id)>{{ $categoria->nome }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="administradora_id" class="block text-sm font-medium text-gray-700">Administradora</label>
            <select id="administradora_id" name="administradora_id" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                <option value="">Todas</option>
                @foreach ($administradoras as $administradora)
                    <option value="{{ $administradora->id }}" @selected((string) request('administradora_id') === (string) $administradora->id)>{{ $administradora->nome }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="imovel_subtipo" class="block text-sm font-medium text-gray-700">Subtipo (Imóveis)</label>
            <select id="imovel_subtipo" name="imovel_subtipo" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                <option value="">Qualquer</option>
                @foreach ($imovelSubtipos as $subtipo)
                    <option value="{{ $subtipo }}" @selected(request('imovel_subtipo') === $subtipo)>{{ str($subtipo)->replace('_', ' ')->ucfirst() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="veiculo_subtipo" class="block text-sm font-medium text-gray-700">Subtipo (Veículos)</label>
            <select id="veiculo_subtipo" name="veiculo_subtipo" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                <option value="">Qualquer</option>
                @foreach ($veiculoSubtipos as $subtipo)
                    <option value="{{ $subtipo }}" @selected(request('veiculo_subtipo') === $subtipo)>{{ str($subtipo)->replace('_', ' ')->ucfirst() }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="w-full rounded-md bg-gray-900 px-4 py-2 text-sm text-white hover:bg-gray-800">Filtrar</button>
            <a href="{{ route('cartas.index') }}" class="w-full rounded-md border border-gray-300 px-4 py-2 text-center text-sm text-gray-700 hover:bg-gray-50">Limpar</a>
        </div>
    </form>

    <div class="mb-4 flex flex-wrap items-center gap-2 text-sm text-gray-600">
        <span>Ordenar por menor:</span>
        @foreach ($colunasOrdenacao as $valor => $rotulo)
            <a href="{{ request()->fullUrlWithQuery(['ordenar_por' => $valor]) }}"
                class="rounded-full border px-3 py-1 {{ $ordenarPor === $valor ? 'border-gray-900 bg-gray-900 text-white' : 'border-gray-300 text-gray-700 hover:bg-gray-50' }}">
                {{ $rotulo }}
            </a>
        @endforeach
        @if ($ordenarPor !== '')
            <a href="{{ request()->fullUrlWithQuery(['ordenar_por' => null]) }}" class="text-gray-500 underline">Mais recentes</a>
        @endif
    </div>

    @if ($cartas->isEmpty())
        <p class="rounded-md border border-gray-200 bg-white p-6 text-sm text-gray-600">Nenhuma carta disponível com esses filtros.</p>
    @else
        <div class="overflow-x-auto rounded-md border border-gray-200 bg-white">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Código</th>
                        <th class="px-4 py-3">Categoria</th>
                        <th class="px-4 py-3">Administradora</th>
                        <th class="px-4 py-3">Crédito</th>
                        <th class="px-4 py-3">Entrada</th>
                        <th class="px-4 py-3">Saldo devedor</th>
                        <th class="px-4 py-3">Parcela</th>
                        <th class="px-4 py-3"></th>
                        @auth
                            <th class="px-4 py-3">Reservar</th>
                        @endauth
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($cartas as $carta)
                        <tr>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $carta->codigo }}</td>
                            <td class="px-4 py-3">
                                {{ $carta->categoria?->nome }}
                                @if ($carta->subcategoria)
                                    <span class="text-gray-500">({{ $carta->subcategoria }})</span>
                                @endif
                                @if ($carta->precisa_revisao)
                                    <span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">revisar</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                {{ $carta->administradora?->nome }}
                                @if ($carta->administradora?->regras_url)
                                    <a href="{{ $carta->administradora->regras_url }}" target="_blank" rel="noopener" class="ml-1 text-xs text-gray-500 underline">regras</a>
                                @endif
                            </td>
                            <td class="px-4 py-3">R$ {{ number_format($carta->credito, 2, ',', '.') }}</td>
                            <td class="px-4 py-3">R$ {{ number_format($carta->entrada, 2, ',', '.') }}</td>
                            <td class="px-4 py-3">R$ {{ number_format($carta->saldo_devedor, 2, ',', '.') }}</td>
                            <td class="px-4 py-3">R$ {{ number_format($carta->valor_parcela, 2, ',', '.') }} em {{ $carta->prazo_meses }}x</td>
                            <td class="px-4 py-3">
                                @if ($carta->atualizadaHoje())
                                    <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800">atualizada hoje</span>
                                @endif
                            </td>
                            @auth
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('reservas.store') }}" class="flex items-center gap-1">
                                        @csrf
                                        <input type="hidden" name="tipo" value="carta">
                                        <input type="hidden" name="id" value="{{ $carta->id }}">
                                        <input type="number" name="comissao_pct" min="0" max="5" step="0.01"
                                            value="{{ auth()->user()->comissao_padrao ?? 0 }}"
                                            class="w-16 rounded-md border border-gray-300 px-2 py-1 text-xs" aria-label="Comissão (%)">
                                        <button type="submit" class="rounded-md bg-gray-900 px-3 py-1 text-xs text-white hover:bg-gray-800">Reservar</button>
                                    </form>
                                    <form method="GET" action="{{ route('fichas.mostrar') }}" target="_blank" class="mt-1 flex items-center gap-1">
                                        <input type="hidden" name="tipo" value="carta">
                                        <input type="hidden" name="id" value="{{ $carta->id }}">
                                        <input type="number" name="comissao_pct" min="0" max="5" step="0.01"
                                            value="{{ auth()->user()->comissao_padrao ?? 0 }}"
                                            class="w-16 rounded-md border border-gray-300 px-2 py-1 text-xs" aria-label="Comissão (%)">
                                        <button type="submit" class="rounded-md border border-gray-300 px-3 py-1 text-xs text-gray-700 hover:bg-gray-50">Gerar ficha PDF</button>
                                    </form>
                                </td>
                            @endauth
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $cartas->withQueryString()->links() }}
        </div>
    @endif

    @guest
        <p class="mt-6 text-sm text-gray-600">
            <a href="{{ route('login') }}" class="underline">Entre</a> para reservar uma carta ou montar uma junção.
        </p>
    @endguest
@endsection
