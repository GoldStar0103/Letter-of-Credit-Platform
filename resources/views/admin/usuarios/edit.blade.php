@extends('layouts.app')

@section('title', 'Editar corretor')

@section('content')
    <div class="mx-auto max-w-sm">
        <h1 class="mb-6 text-2xl font-semibold">Editar corretor</h1>

        @if ($errors->any())
            <div class="mb-4 rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
                @foreach ($errors->all() as $erro)
                    <p>{{ $erro }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.usuarios.update', $usuario) }}" class="space-y-4">
            @csrf
            @method('PUT')

            @include('admin.usuarios._campos', ['usuario' => $usuario])

            <button type="submit" class="w-full rounded-md bg-gray-900 px-4 py-2 text-white hover:bg-gray-800">
                Salvar
            </button>
        </form>
    </div>
@endsection
