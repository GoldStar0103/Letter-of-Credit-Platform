@extends('layouts.app')

@section('title', 'Entrar')

@section('content')
    <div class="mx-auto max-w-sm">
        <x-page-header title="Entrar" />

        @if ($errors->any())
            <x-alert tone="error" class="mb-4">
                @foreach ($errors->all() as $erro)
                    <p>{{ $erro }}</p>
                @endforeach
            </x-alert>
        @endif

        <x-card class="p-6">
            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf

                <x-field label="E-mail" name="email" type="email" :value="old('email')" required autofocus />

                <x-field label="Senha" name="password" type="password" required />

                <x-checkbox name="remember">Manter conectado</x-checkbox>

                <x-button type="submit" class="w-full">Entrar</x-button>
            </form>
        </x-card>
    </div>
@endsection
