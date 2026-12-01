@extends('layouts.app')

@section('title', 'Junções de cartas')

@section('content')
    <x-page-header title="Junções de cartas" subtitle="Combine duas ou mais cartas disponíveis da mesma categoria e administradora para somar o crédito." />

    <h2 class="mb-3 text-lg font-semibold text-slate-900">Montar uma junção</h2>

    @if ($cartasDisponiveis->isEmpty())
        <x-empty-state class="mb-10">Nenhuma carta disponível para combinar agora.</x-empty-state>
    @else
        <x-card class="mb-10 p-4">
            <form method="POST" action="{{ route('juncoes.store') }}">
                @csrf

                @if ($errors->any())
                    <x-alert tone="error" class="mb-4">
                        @foreach ($errors->all() as $erro)
                            <p>{{ $erro }}</p>
                        @endforeach
                    </x-alert>
                @endif

                <div class="max-h-80 overflow-y-auto rounded-lg border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th class="px-4 py-2"></th>
                                <th class="px-4 py-2">Código</th>
                                <th class="px-4 py-2">Categoria</th>
                                <th class="px-4 py-2">Administradora</th>
                                <th class="px-4 py-2">Crédito</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($cartasDisponiveis as $carta)
                                <tr class="transition-colors hover:bg-slate-50/70">
                                    <td class="px-4 py-2">
                                        <input type="checkbox" name="carta_ids[]" value="{{ $carta->id }}"
                                            class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-2 focus:ring-slate-900/20"
                                            @checked(collect(old('carta_ids', []))->contains($carta->id))>
                                    </td>
                                    <td class="px-4 py-2 font-medium text-slate-900">{{ $carta->codigo }}</td>
                                    <td class="px-4 py-2">{{ $carta->categoria?->nome }}</td>
                                    <td class="px-4 py-2">
                                        @if ($carta->administradora?->logo_path)
                                            <img src="{{ asset($carta->administradora->logo_path) }}" alt="{{ $carta->administradora->nome }}" class="h-5 max-w-[4.5rem] object-contain">
                                        @else
                                            {{ $carta->administradora?->nome }}
                                        @endif
                                    </td>
                                    <td class="px-4 py-2">R$ {{ number_format($carta->credito, 2, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <x-button type="submit" class="mt-4">Criar junção</x-button>
                <p class="mt-2 text-xs text-slate-500">Selecione ao menos duas cartas da mesma categoria e administradora.</p>
            </form>
        </x-card>
    @endif

    <h2 class="mb-3 text-lg font-semibold text-slate-900">Junções disponíveis</h2>

    @if ($juncoes->isEmpty())
        <x-empty-state>Nenhuma junção criada ainda.</x-empty-state>
    @else
        <div class="space-y-3">
            @foreach ($juncoes as $juncao)
                <x-card class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div>
                        <p class="font-medium text-slate-900">{{ $juncao->categoria?->nome }} — {{ $juncao->administradora?->nome }}</p>
                        <p class="text-sm text-slate-600">Cartas: {{ $juncao->cartas->pluck('codigo')->implode(', ') }}</p>
                        <p class="text-sm text-slate-600">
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
                                    class="w-16 rounded-md border border-slate-300 px-2 py-1 text-xs focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-900/10" aria-label="Comissão (%)">
                                <x-button type="submit" size="sm">Reservar</x-button>
                            </form>
                            <form method="GET" action="{{ route('fichas.mostrar') }}" target="_blank" class="mt-1 flex items-center gap-1">
                                <input type="hidden" name="tipo" value="juncao">
                                <input type="hidden" name="id" value="{{ $juncao->id }}">
                                <input type="number" name="comissao_pct" min="0" max="5" step="0.01"
                                    value="{{ auth()->user()->comissao_padrao ?? 0 }}"
                                    class="w-16 rounded-md border border-slate-300 px-2 py-1 text-xs focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-900/10" aria-label="Comissão (%)">
                                <x-button type="submit" variant="secondary" size="sm">Gerar ficha PDF</x-button>
                            </form>
                        </div>
                    @endauth
                </x-card>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $juncoes->withQueryString()->links() }}
        </div>
    @endif
@endsection
