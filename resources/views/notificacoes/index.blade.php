@extends('layouts.app')

@section('title', 'Notificações')

@section('content')
    <x-page-header title="Notificações" />

    @if ($notificacoes->isEmpty())
        <x-empty-state>Nenhuma notificação por aqui ainda.</x-empty-state>
    @else
        <div class="space-y-3">
            @foreach ($notificacoes as $notificacao)
                <x-card class="flex items-center justify-between gap-3 p-4 {{ $notificacao->read_at ? 'opacity-60' : '' }}">
                    <div>
                        <p class="text-sm text-slate-900">{{ $notificacao->data['mensagem'] ?? '' }}</p>
                        <p class="text-xs text-slate-500">{{ $notificacao->created_at->format('d/m/Y H:i') }}</p>
                    </div>

                    @if (! $notificacao->read_at)
                        <form method="POST" action="{{ route('notificacoes.marcar_lida', $notificacao) }}">
                            @csrf
                            @method('PATCH')
                            <x-button type="submit" variant="secondary" size="sm">Marcar como lida</x-button>
                        </form>
                    @endif
                </x-card>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $notificacoes->withQueryString()->links() }}
        </div>
    @endif
@endsection
