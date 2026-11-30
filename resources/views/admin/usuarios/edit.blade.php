@extends('layouts.app')

@section('title', 'Editar corretor')

@section('content')
    <div class="mx-auto max-w-sm">
        <x-page-header title="Editar corretor" />

        @if ($errors->any())
            <x-alert tone="error" class="mb-4">
                @foreach ($errors->all() as $erro)
                    <p>{{ $erro }}</p>
                @endforeach
            </x-alert>
        @endif

        <x-card class="p-6">
            <form method="POST" action="{{ route('admin.usuarios.update', $usuario) }}" class="space-y-4">
                @csrf
                @method('PUT')

                @include('admin.usuarios._campos', ['usuario' => $usuario])

                <x-button type="submit" class="w-full">Salvar</x-button>
            </form>
        </x-card>
    </div>
@endsection
