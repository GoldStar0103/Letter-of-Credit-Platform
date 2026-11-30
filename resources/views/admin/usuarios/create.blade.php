@extends('layouts.app')

@section('title', 'Novo corretor')

@section('content')
    <div class="mx-auto max-w-sm">
        <x-page-header title="Novo corretor" />

        @if ($errors->any())
            <x-alert tone="error" class="mb-4">
                @foreach ($errors->all() as $erro)
                    <p>{{ $erro }}</p>
                @endforeach
            </x-alert>
        @endif

        <x-card class="p-6">
            <form method="POST" action="{{ route('admin.usuarios.store') }}" class="space-y-4">
                @csrf

                @include('admin.usuarios._campos', ['usuario' => null])

                <x-button type="submit" class="w-full">Criar</x-button>
            </form>
        </x-card>
    </div>
@endsection
