@extends('layouts.app')

@section('title', 'Corretores')

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Corretores</h1>
        <a href="{{ route('admin.usuarios.create') }}" class="rounded-md bg-gray-900 px-4 py-2 text-sm text-white hover:bg-gray-800">Novo corretor</a>
    </div>

    @if ($usuarios->isEmpty())
        <p class="rounded-md border border-gray-200 bg-white p-6 text-sm text-gray-600">Nenhum usuário cadastrado ainda.</p>
    @else
        <div class="overflow-x-auto rounded-md border border-gray-200 bg-white">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-2">Nome</th>
                        <th class="px-4 py-2">E-mail</th>
                        <th class="px-4 py-2">Perfil</th>
                        <th class="px-4 py-2">Comissão padrão</th>
                        <th class="px-4 py-2">Categoria de interesse</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($usuarios as $usuario)
                        <tr>
                            <td class="px-4 py-2 font-medium text-gray-900">{{ $usuario->name }}</td>
                            <td class="px-4 py-2">{{ $usuario->email }}</td>
                            <td class="px-4 py-2">{{ $usuario->role }}</td>
                            <td class="px-4 py-2">{{ $usuario->comissao_padrao !== null ? $usuario->comissao_padrao.'%' : '—' }}</td>
                            <td class="px-4 py-2">{{ $usuario->categoriaInteresse?->nome ?? '—' }}</td>
                            <td class="px-4 py-2"><a href="{{ route('admin.usuarios.edit', $usuario) }}" class="text-sm text-gray-700 underline hover:text-gray-900">Editar</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
