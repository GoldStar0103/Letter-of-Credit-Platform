@extends('layouts.app')

@section('title', 'Minhas reservas')

@section('content')
    <x-page-header title="Minhas reservas" />

    @if ($reservas->isEmpty())
        <x-empty-state>
            Você ainda não tem reservas. Volte ao <a href="{{ route('cartas.index') }}" class="underline underline-offset-2 hover:text-slate-900">catálogo</a> para reservar uma carta.
        </x-empty-state>
    @else
        <div class="space-y-4">
            @foreach ($reservas as $reserva)
                @php
                    $resumo = \App\Support\ResumoReservaFormatter::gerar($reserva);
                    $pendentes = array_values(array_diff(\App\Models\ReservaDocumento::TIPOS, $reserva->documentos->pluck('tipo')->all()));
                    $statusTone = match ($reserva->status) {
                        'ativa' => 'blue',
                        'concluida' => 'green',
                        'cancelada', 'expirada' => 'neutral',
                        default => 'neutral',
                    };
                @endphp
                <x-card class="p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="font-medium text-slate-900">{{ class_basename($reserva->reservavel_type) === 'Juncao' ? 'Junção' : 'Carta' }}</span>
                            <x-badge :tone="$statusTone">{{ $reserva->status }}</x-badge>
                        </div>

                        @if ($reserva->status === 'ativa')
                            <span class="text-xs text-slate-500">Expira em {{ $reserva->expira_em->format('d/m/Y H:i') }}</span>
                        @endif
                    </div>

                    <pre id="resumo-{{ $reserva->id }}" class="mt-3 whitespace-pre-wrap rounded-lg bg-slate-50 p-3 text-xs text-slate-700">{{ $resumo }}</pre>

                    <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                        <x-button type="button" data-copy-target="#resumo-{{ $reserva->id }}" variant="secondary" size="sm">Copiar</x-button>

                        <x-button href="https://wa.me/?text={{ rawurlencode($resumo) }}" target="_blank" variant="success" size="sm">Compartilhar no WhatsApp</x-button>

                        <x-button href="{{ route('reservas.documentos.show', $reserva->documentos_token) }}" variant="secondary" size="sm">Link de documentos</x-button>

                        <x-button href="{{ route('fichas.mostrar', ['tipo' => class_basename($reserva->reservavel_type) === 'Juncao' ? 'juncao' : 'carta', 'id' => $reserva->reservavel_id, 'comissao_pct' => $reserva->comissao_pct]) }}" target="_blank" variant="secondary" size="sm">Gerar ficha PDF</x-button>

                        @if ($reserva->preAnaliseCompleta())
                            <x-badge tone="green">pré-análise completa</x-badge>
                        @else
                            <x-badge tone="amber">
                                pendente: {{ collect($pendentes)->map(fn ($tipo) => \App\Models\ReservaDocumento::ROTULOS[$tipo])->implode(', ') }}
                            </x-badge>
                        @endif
                    </div>

                    @if ($reserva->status === 'ativa')
                        <div class="mt-3 flex gap-2">
                            <form method="POST" action="{{ route('reservas.concluir', $reserva) }}">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" size="sm">Concluir venda</x-button>
                            </form>
                            <form method="POST" action="{{ route('reservas.cancelar', $reserva) }}">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" variant="secondary" size="sm">Cancelar</x-button>
                            </form>
                        </div>
                    @endif
                </x-card>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $reservas->withQueryString()->links() }}
        </div>
    @endif
@endsection
