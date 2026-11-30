@extends('layouts.app')

@section('title', 'Notificações')

@section('content')
    <h1 class="mb-6 text-2xl font-semibold">Notificações</h1>

    @if ($notificacoes->isEmpty())
        <p class="rounded-md border border-gray-200 bg-white p-6 text-sm text-gray-600">Nenhuma notificação por aqui ainda.</p>
    @else
        <div class="space-y-3">
            @foreach ($notificacoes as $notificacao)
                <div class="flex items-center justify-between gap-3 rounded-md border border-gray-200 bg-white p-4 {{ $notificacao->read_at ? 'opacity-60' : '' }}">
                    <div>
                        <p class="text-sm text-gray-900">{{ $notificacao->data['mensagem'] ?? '' }}</p>
                        <p class="text-xs text-gray-500">{{ $notificacao->created_at->format('d/m/Y H:i') }}</p>
                    </div>

                    @if (! $notificacao->read_at)
                        <form method="POST" action="{{ route('notificacoes.marcar_lida', $notificacao) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">Marcar como lida</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $notificacoes->withQueryString()->links() }}
        </div>
    @endif
@endsection
