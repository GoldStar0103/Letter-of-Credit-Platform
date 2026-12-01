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
    <x-page-header title="Catálogo de cartas contempladas" subtitle="Filtre por categoria, administradora e subtipo para encontrar a carta certa." />

    <x-card class="mb-6 p-4">
        <form method="GET" action="{{ route('cartas.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <x-input-label for="categoria_id">Categoria</x-input-label>
                <x-select id="categoria_id" name="categoria_id" class="mt-1">
                    <option value="">Todas</option>
                    @foreach ($categorias as $categoria)
                        <option value="{{ $categoria->id }}" @selected((string) request('categoria_id') === (string) $categoria->id)>{{ $categoria->nome }}</option>
                    @endforeach
                </x-select>
            </div>

            <div>
                <x-input-label for="administradora_id">Administradora</x-input-label>
                <x-select id="administradora_id" name="administradora_id" class="mt-1">
                    <option value="">Todas</option>
                    @foreach ($administradoras as $administradora)
                        <option value="{{ $administradora->id }}" @selected((string) request('administradora_id') === (string) $administradora->id)>{{ $administradora->nome }}</option>
                    @endforeach
                </x-select>
            </div>

            <div>
                <x-input-label for="imovel_subtipo">Subtipo (Imóveis)</x-input-label>
                <x-select id="imovel_subtipo" name="imovel_subtipo" class="mt-1">
                    <option value="">Qualquer</option>
                    @foreach ($imovelSubtipos as $subtipo)
                        <option value="{{ $subtipo }}" @selected(request('imovel_subtipo') === $subtipo)>{{ str($subtipo)->replace('_', ' ')->ucfirst() }}</option>
                    @endforeach
                </x-select>
            </div>

            <div>
                <x-input-label for="veiculo_subtipo">Subtipo (Veículos)</x-input-label>
                <x-select id="veiculo_subtipo" name="veiculo_subtipo" class="mt-1">
                    <option value="">Qualquer</option>
                    @foreach ($veiculoSubtipos as $subtipo)
                        <option value="{{ $subtipo }}" @selected(request('veiculo_subtipo') === $subtipo)>{{ str($subtipo)->replace('_', ' ')->ucfirst() }}</option>
                    @endforeach
                </x-select>
            </div>

            <div>
                <x-input-label for="ano_fabricacao">Ano de fabricação (Veículos)</x-input-label>
                <x-text-input id="ano_fabricacao" name="ano_fabricacao" type="number" min="1900" max="2100"
                    value="{{ request('ano_fabricacao') }}" placeholder="Ex: 2020" class="mt-1" />
                <p class="mt-1 text-xs text-slate-500">Só filtra junto com um subtipo de veículo selecionado acima.</p>
            </div>

            <div class="flex items-end gap-2">
                <x-button type="submit" class="w-full">Filtrar</x-button>
                <x-button href="{{ route('cartas.index') }}" variant="secondary" class="w-full">Limpar</x-button>
            </div>
        </form>
    </x-card>

    <div class="mb-4 flex flex-wrap items-center gap-2 text-sm text-slate-600">
        <span>Ordenar por menor:</span>
        @foreach ($colunasOrdenacao as $valor => $rotulo)
            <a href="{{ request()->fullUrlWithQuery(['ordenar_por' => $valor]) }}"
                class="rounded-full border px-3 py-1 {{ $ordenarPor === $valor ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 text-slate-700 hover:bg-white' }}">
                {{ $rotulo }}
            </a>
        @endforeach
        @if ($ordenarPor !== '')
            <a href="{{ request()->fullUrlWithQuery(['ordenar_por' => null]) }}" class="text-slate-500 underline underline-offset-2">Mais recentes</a>
        @endif
    </div>

    @if ($cartas->isEmpty())
        <x-empty-state>Nenhuma carta disponível com esses filtros.</x-empty-state>
    @else
        <x-card class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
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
                <tbody class="divide-y divide-slate-100">
                    @foreach ($cartas as $carta)
                        <tr class="transition-colors hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $carta->codigo }}</td>
                            <td class="px-4 py-3">
                                {{ $carta->categoria?->nome }}
                                @if ($carta->subcategoria)
                                    <span class="text-slate-500">({{ $carta->subcategoria }})</span>
                                @endif
                                @if ($carta->precisa_revisao)
                                    <x-badge tone="amber" class="ml-1">revisar</x-badge>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5">
                                    @if ($carta->administradora?->logo_path)
                                        <img src="{{ asset($carta->administradora->logo_path) }}" alt="{{ $carta->administradora->nome }}" class="h-5 max-w-[4.5rem] object-contain">
                                    @else
                                        {{ $carta->administradora?->nome }}
                                    @endif
                                </span>
                                @if ($carta->administradora?->regras_url)
                                    <a href="{{ $carta->administradora->regras_url }}" target="_blank" rel="noopener" class="ml-1 text-xs text-slate-500 underline underline-offset-2 hover:text-slate-800">regras</a>
                                @endif
                            </td>
                            <td class="px-4 py-3">R$ {{ number_format($carta->credito, 2, ',', '.') }}</td>
                            <td class="px-4 py-3">
                                R$ {{ number_format($carta->entrada, 2, ',', '.') }}
                                @if ($carta->credito > 0)
                                    <span class="text-xs text-slate-500">({{ number_format($carta->entrada / $carta->credito * 100, 1, ',', '.') }}%)</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">R$ {{ number_format($carta->saldo_devedor, 2, ',', '.') }}</td>
                            <td class="px-4 py-3">R$ {{ number_format($carta->valor_parcela, 2, ',', '.') }} em {{ $carta->prazo_meses }}x</td>
                            <td class="px-4 py-3">
                                @if ($carta->atualizadaHoje())
                                    <x-badge tone="green">atualizada hoje</x-badge>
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
                                            class="w-16 rounded-md border border-slate-300 px-2 py-1 text-xs focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-900/10" aria-label="Comissão (%)">
                                        <x-button type="submit" size="sm">Reservar</x-button>
                                    </form>
                                    <form method="GET" action="{{ route('fichas.mostrar') }}" target="_blank" class="mt-1 flex items-center gap-1">
                                        <input type="hidden" name="tipo" value="carta">
                                        <input type="hidden" name="id" value="{{ $carta->id }}">
                                        <input type="number" name="comissao_pct" min="0" max="5" step="0.01"
                                            value="{{ auth()->user()->comissao_padrao ?? 0 }}"
                                            class="w-16 rounded-md border border-slate-300 px-2 py-1 text-xs focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-900/10" aria-label="Comissão (%)">
                                        <x-button type="submit" variant="secondary" size="sm">Gerar ficha PDF</x-button>
                                    </form>
                                </td>
                            @endauth
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>

        <div class="mt-4">
            {{ $cartas->withQueryString()->links() }}
        </div>
    @endif

    @guest
        <p class="mt-6 text-sm text-slate-600">
            <a href="{{ route('login') }}" class="underline underline-offset-2 hover:text-slate-900">Entre</a> para reservar uma carta ou montar uma junção.
        </p>
    @endguest
@endsection
