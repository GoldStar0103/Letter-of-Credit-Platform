@extends('layouts.app')

@section('title', 'Regras das administradoras')

@section('content')
    <h1 class="mb-2 text-2xl font-semibold">Regras das administradoras</h1>
    <p class="mb-6 text-sm text-gray-600">Cada administradora tem suas próprias regras de aceitação por tipo de bem. Consulte o documento oficial antes de montar a proposta.</p>

    @if ($administradoras->isEmpty())
        <p class="rounded-md border border-gray-200 bg-white p-6 text-sm text-gray-600">Nenhuma administradora cadastrada ainda.</p>
    @else
        <ul class="divide-y divide-gray-200 rounded-md border border-gray-200 bg-white">
            @foreach ($administradoras as $administradora)
                <li class="flex items-center justify-between px-4 py-3">
                    <span class="font-medium text-gray-900">{{ $administradora->nome }}</span>

                    @if ($administradora->regras_url)
                        <a href="{{ $administradora->regras_url }}" target="_blank" rel="noopener" class="text-sm text-gray-700 underline hover:text-gray-900">Ver regras</a>
                    @else
                        <span class="text-sm text-gray-400">Regras não cadastradas</span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
@endsection
