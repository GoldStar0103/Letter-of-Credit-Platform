@extends('layouts.app')

@section('title', 'Corretores')

@section('content')
    <x-page-header title="Corretores">
        <x-slot:actions>
            <x-button href="{{ route('admin.usuarios.create') }}">Novo corretor</x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($usuarios->isEmpty())
        <x-empty-state>Nenhum usuário cadastrado ainda.</x-empty-state>
    @else
        <x-card class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-2">Nome</th>
                        <th class="px-4 py-2">E-mail</th>
                        <th class="px-4 py-2">Perfil</th>
                        <th class="px-4 py-2">Comissão padrão</th>
                        <th class="px-4 py-2">Categoria de interesse</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($usuarios as $usuario)
                        <tr class="transition-colors hover:bg-slate-50/70">
                            <td class="px-4 py-2 font-medium text-slate-900">{{ $usuario->name }}</td>
                            <td class="px-4 py-2">{{ $usuario->email }}</td>
                            <td class="px-4 py-2"><x-badge :tone="$usuario->role === 'admin' ? 'blue' : 'neutral'">{{ $usuario->role }}</x-badge></td>
                            <td class="px-4 py-2">{{ $usuario->comissao_padrao !== null ? $usuario->comissao_padrao.'%' : '—' }}</td>
                            <td class="px-4 py-2">{{ $usuario->categoriaInteresse?->nome ?? '—' }}</td>
                            <td class="px-4 py-2"><a href="{{ route('admin.usuarios.edit', $usuario) }}" class="text-sm font-medium text-slate-700 hover:text-slate-900">Editar</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>
    @endif
@endsection
