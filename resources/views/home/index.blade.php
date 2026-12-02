@extends('layouts.app')

@section('title', 'Buscar crédito')

@section('content')
    <div class="mb-8 rounded-xl border border-slate-200 bg-gradient-to-br from-brand to-slate-900 p-6 text-white shadow-sm sm:p-8">
        <h1 class="text-2xl font-bold uppercase tracking-tight sm:text-3xl">O maior banco de cartas contempladas do Brasil</h1>
        <p class="mt-2 max-w-2xl text-sm text-slate-200 sm:text-base">
            Atuamos com as melhores administradoras do mercado e direcionamos a carta certa para o objetivo do seu cliente — com processo 100% seguro, do início ao fim.
        </p>
        <div class="mt-4 flex flex-wrap gap-2">
            <x-badge tone="white">Contrato digital</x-badge>
            <x-badge tone="white">100% seguro</x-badge>
            <x-badge tone="white">Melhores administradoras do mercado</x-badge>
        </div>
    </div>

    <div class="mb-8">
        <h2 class="text-lg font-semibold tracking-tight text-slate-900">Como funciona</h2>
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ([
                ['Selecione a carta', 'Escolha por categoria, administradora, saldo devedor ou objetivo do cliente.'],
                ['Pré-reserva', 'Clique em pré-reserva e fazemos uma pré-análise para saber se o cliente tem aprovação.'],
                ['Sinal e análise', 'O cliente paga o sinal de reserva e iniciamos a análise na administradora e a transferência da cota.'],
                ['Aprovação', 'Aprovado, o cliente paga o restante da entrada. Reprovado, devolvemos 100% do valor da reserva.'],
                ['Faturamento', 'Damos início ao processo de faturamento do bem.'],
            ] as $index => [$titulo, $descricao])
                <x-card class="overflow-hidden p-0">
                    <div class="h-1.5 bg-brand"></div>
                    <div class="p-4">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand text-sm font-bold text-white">{{ $index + 1 }}</span>
                        <p class="mt-3 text-base font-semibold text-slate-900">{{ $titulo }}</p>
                        <p class="mt-1 text-sm text-slate-600">{{ $descricao }}</p>
                    </div>
                </x-card>
            @endforeach
        </div>
        <p class="mt-4 text-sm text-slate-500">Todo o processo com contrato digital e 100% seguro.</p>
    </div>

    <x-page-header title="Buscar crédito" subtitle="Informe o crédito desejado e veja até 3 propostas de junção — otimizadas por menor parcela, menor entrada e menor saldo devedor." />

    <x-card class="mb-8 p-4">
        <form method="GET" action="{{ route('home') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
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
            </div>

            <div>
                <x-input-label for="credito_desejado">Crédito desejado (R$)</x-input-label>
                <x-text-input id="credito_desejado" name="credito_desejado" type="number" min="0" step="0.01"
                    value="{{ request('credito_desejado') }}" placeholder="Ex: 300000" class="mt-1" required />
            </div>

            <div>
                <x-input-label for="entrada_maxima">Entrada máxima (opcional)</x-input-label>
                <x-text-input id="entrada_maxima" name="entrada_maxima" type="number" min="0" step="0.01"
                    value="{{ request('entrada_maxima') }}" class="mt-1" />
            </div>

            <div>
                <x-input-label for="parcela_maxima">Parcela máxima (opcional)</x-input-label>
                <x-text-input id="parcela_maxima" name="parcela_maxima" type="number" min="0" step="0.01"
                    value="{{ request('parcela_maxima') }}" class="mt-1" />
            </div>

            <div class="flex items-end">
                <x-button type="submit" class="w-full">Buscar propostas</x-button>
            </div>
        </form>
    </x-card>

    @if ($propostas !== null)
        @php $algumaProposta = collect($propostas)->filter()->isNotEmpty(); @endphp

        @if (! $algumaProposta)
            <x-empty-state>Nenhuma combinação de cartas disponíveis chega perto desse crédito com os filtros escolhidos.</x-empty-state>
        @else
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                @foreach ($propostas as $objetivo => $proposta)
                    @continue(! $proposta)
                    <x-card class="flex flex-col overflow-hidden p-0 transition-shadow hover:shadow-md">
                        <div class="flex items-center justify-between gap-2 bg-brand px-5 py-3">
                            <span class="text-sm font-bold uppercase tracking-wide text-white">{{ \App\Services\PropostaJuncaoService::ROTULOS[$objetivo] }}</span>
                            <span class="rounded-full bg-white/20 px-2 py-0.5 text-xs font-semibold text-white">{{ $proposta['cartas']->count() }} carta(s)</span>
                        </div>

                        <div class="flex flex-1 flex-col p-5">
                        <div class="flex items-center gap-2">
                            @if ($proposta['administradora']->logo_path)
                                <img src="{{ asset($proposta['administradora']->logo_path) }}" alt="{{ $proposta['administradora']->nome }}" class="h-6 max-w-[6rem] object-contain">
                            @else
                                <p class="text-sm font-medium text-slate-900">{{ $proposta['administradora']->nome }}</p>
                            @endif
                        </div>

                        @unless ($proposta['atingiu_credito'])
                            <x-badge tone="amber" class="mt-2 self-start">não atinge o crédito desejado — mostrando a combinação mais próxima</x-badge>
                        @endunless

                        @unless ($proposta['tem_dado_real'])
                            <x-badge tone="amber" class="mt-2 self-start">nenhuma carta disponível informa esse dado — valor abaixo é só estimativa</x-badge>
                        @endunless

                        <dl class="mt-4 space-y-2 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Crédito total</dt>
                                <dd class="font-medium text-slate-900">R$ {{ number_format($proposta['credito_total'], 2, ',', '.') }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Entrada total</dt>
                                <dd class="font-medium text-slate-900">
                                    R$ {{ number_format($proposta['entrada_total'], 2, ',', '.') }}
                                    @if ($proposta['credito_total'] > 0)
                                        <span class="text-xs text-slate-500">({{ number_format($proposta['entrada_total'] / $proposta['credito_total'] * 100, 1, ',', '.') }}%)</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Parcela total</dt>
                                <dd class="font-medium text-slate-900">R$ {{ number_format($proposta['parcela_total'], 2, ',', '.') }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Saldo devedor total</dt>
                                <dd class="font-medium text-slate-900">R$ {{ number_format($proposta['saldo_devedor_total'], 2, ',', '.') }}</dd>
                            </div>
                        </dl>

                        <details class="mt-4 text-sm">
                            <summary class="cursor-pointer font-medium text-slate-700 hover:text-slate-900">Ver cartas</summary>
                            <ul class="mt-2 space-y-1 text-slate-600">
                                @foreach ($proposta['cartas'] as $carta)
                                    <li>{{ $carta->codigo }} — R$ {{ number_format($carta->credito, 2, ',', '.') }}</li>
                                @endforeach
                            </ul>
                        </details>

                        <div class="mt-auto pt-5">
                            @auth
                                @if ($proposta['cartas']->count() === 1)
                                    <form method="POST" action="{{ route('reservas.store') }}" class="flex items-center gap-1">
                                        @csrf
                                        <input type="hidden" name="tipo" value="carta">
                                        <input type="hidden" name="id" value="{{ $proposta['cartas']->first()->id }}">
                                        <input type="number" name="comissao_pct" min="0" max="5" step="0.01"
                                            value="{{ auth()->user()->comissao_padrao ?? 0 }}"
                                            class="w-16 rounded-md border border-slate-300 px-2 py-1 text-xs focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-900/10" aria-label="Comissão (%)">
                                        <x-button type="submit" size="sm" class="flex-1">Reservar esta proposta</x-button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('juncoes.store') }}">
                                        @csrf
                                        @foreach ($proposta['cartas'] as $carta)
                                            <input type="hidden" name="carta_ids[]" value="{{ $carta->id }}">
                                        @endforeach
                                        <x-button type="submit" size="sm" class="w-full">Reservar esta proposta</x-button>
                                    </form>
                                    <p class="mt-1 text-xs text-slate-500">Cria a junção; a reserva (com sua comissão) fica disponível na próxima tela.</p>
                                @endif
                            @else
                                <x-button href="{{ route('login') }}" variant="secondary" size="sm" class="w-full">Entre para reservar</x-button>
                            @endauth
                        </div>
                        </div>
                    </x-card>
                @endforeach
            </div>

            <div class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-5">
                <div>
                    <p class="font-medium text-slate-900">Não encontrou a combinação ideal?</p>
                    <p class="text-sm text-slate-600">Veja todas as cartas disponíveis e monte sua proposta manualmente.</p>
                </div>
                <x-button href="{{ route('cartas.index') }}" variant="secondary">Ver catálogo completo</x-button>
            </div>
        @endif
    @endif
@endsection
