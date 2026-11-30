@extends('layouts.app')

@section('title', 'Minhas reservas')

@section('content')
    <h1 class="mb-6 text-2xl font-semibold">Minhas reservas</h1>

    @if ($reservas->isEmpty())
        <p class="rounded-md border border-gray-200 bg-white p-6 text-sm text-gray-600">
            Você ainda não tem reservas. Volte ao <a href="{{ route('cartas.index') }}" class="underline">catálogo</a> para reservar uma carta.
        </p>
    @else
        <div class="space-y-4">
            @foreach ($reservas as $reserva)
                @php
                    $resumo = \App\Support\ResumoReservaFormatter::gerar($reserva);
                    $pendentes = array_values(array_diff(\App\Models\ReservaDocumento::TIPOS, $reserva->documentos->pluck('tipo')->all()));
                @endphp
                <div class="rounded-md border border-gray-200 bg-white p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-medium text-gray-900">{{ class_basename($reserva->reservavel_type) === 'Juncao' ? 'Junção' : 'Carta' }}</span>
                            <span class="ml-2 rounded-full px-2 py-0.5 text-xs
                                {{ match ($reserva->status) {
                                    'ativa' => 'bg-blue-100 text-blue-800',
                                    'concluida' => 'bg-green-100 text-green-800',
                                    'cancelada', 'expirada' => 'bg-gray-100 text-gray-700',
                                    default => 'bg-gray-100 text-gray-700',
                                } }}">
                                {{ $reserva->status }}
                            </span>
                        </div>

                        @if ($reserva->status === 'ativa')
                            <span class="text-xs text-gray-500">Expira em {{ $reserva->expira_em->format('d/m/Y H:i') }}</span>
                        @endif
                    </div>

                    <pre class="mt-3 whitespace-pre-wrap rounded-md bg-gray-50 p-3 text-xs text-gray-700">{{ $resumo }}</pre>

                    <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                        <a href="https://wa.me/?text={{ rawurlencode($resumo) }}" target="_blank" rel="noopener" class="rounded-md bg-green-600 px-3 py-1.5 text-white hover:bg-green-700">Compartilhar no WhatsApp</a>

                        <a href="{{ route('reservas.documentos.show', $reserva->documentos_token) }}" class="rounded-md border border-gray-300 px-3 py-1.5 text-gray-700 hover:bg-gray-50">Link de documentos</a>

                        <a href="{{ route('fichas.mostrar', ['tipo' => class_basename($reserva->reservavel_type) === 'Juncao' ? 'juncao' : 'carta', 'id' => $reserva->reservavel_id, 'comissao_pct' => $reserva->comissao_pct]) }}" target="_blank" class="rounded-md border border-gray-300 px-3 py-1.5 text-gray-700 hover:bg-gray-50">Gerar ficha PDF</a>

                        @if ($reserva->preAnaliseCompleta())
                            <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800">pré-análise completa</span>
                        @else
                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">
                                pendente: {{ collect($pendentes)->map(fn ($tipo) => \App\Models\ReservaDocumento::ROTULOS[$tipo])->implode(', ') }}
                            </span>
                        @endif
                    </div>

                    @if ($reserva->status === 'ativa')
                        <div class="mt-3 flex gap-2">
                            <form method="POST" action="{{ route('reservas.concluir', $reserva) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="rounded-md bg-gray-900 px-3 py-1.5 text-sm text-white hover:bg-gray-800">Concluir venda</button>
                            </form>
                            <form method="POST" action="{{ route('reservas.cancelar', $reserva) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">Cancelar</button>
                            </form>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $reservas->withQueryString()->links() }}
        </div>
    @endif
@endsection
