@extends('layouts.app')

@section('title', 'Regras das administradoras')

@section('content')
    <x-page-header title="Regras das administradoras" subtitle="Cada administradora tem suas próprias regras de aceitação por tipo de bem. Consulte o documento oficial antes de montar a proposta." />

    @if ($administradoras->isEmpty())
        <x-empty-state>Nenhuma administradora cadastrada ainda.</x-empty-state>
    @else
        <x-card class="divide-y divide-slate-100">
            @foreach ($administradoras as $administradora)
                <div class="flex items-center justify-between gap-3 px-5 py-4 transition-colors hover:bg-slate-50/70">
                    <span class="flex items-center gap-3">
                        @if ($administradora->logo_path)
                            <img src="{{ asset($administradora->logo_path) }}" alt="{{ $administradora->nome }}" class="h-7 max-w-[7rem] object-contain">
                        @endif
                        <span class="font-medium text-slate-900">{{ $administradora->nome }}</span>
                    </span>

                    @if ($administradora->regras_url)
                        <a href="{{ $administradora->regras_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-sm font-medium text-slate-700 hover:text-slate-900">
                            Ver regras
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" class="h-3.5 w-3.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                            </svg>
                        </a>
                    @else
                        <x-badge tone="neutral">Regras não cadastradas</x-badge>
                    @endif
                </div>
            @endforeach
        </x-card>
    @endif
@endsection
