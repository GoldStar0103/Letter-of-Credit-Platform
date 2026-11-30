@extends('layouts.app')

@section('title', 'Envio de documentos')

@section('content')
    <div class="mx-auto max-w-lg">
        <x-page-header title="Envio de documentos" subtitle="Envie os documentos abaixo para dar andamento à sua reserva. Aceitamos PDF, JPG ou PNG, até 10MB por arquivo." />

        @if ($reserva->status !== 'ativa')
            <x-alert tone="error" class="mb-6">
                Esta reserva não está mais ativa. Não é possível enviar novos documentos.
            </x-alert>
        @endif

        <x-card class="mb-6 divide-y divide-slate-100">
            @foreach (\App\Models\ReservaDocumento::TIPOS as $tipo)
                <div class="flex items-center justify-between px-5 py-3 text-sm">
                    <span>{{ \App\Models\ReservaDocumento::ROTULOS[$tipo] }}</span>
                    @if (in_array($tipo, $enviados, true))
                        <x-badge tone="green">recebido</x-badge>
                    @else
                        <x-badge tone="amber">pendente</x-badge>
                    @endif
                </div>
            @endforeach
        </x-card>

        @if ($reserva->status === 'ativa')
            @if ($errors->any())
                <x-alert tone="error" class="mb-4">
                    @foreach ($errors->all() as $erro)
                        <p>{{ $erro }}</p>
                    @endforeach
                </x-alert>
            @endif

            <x-card class="p-4">
                <form method="POST" action="{{ route('reservas.documentos.store', $token) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="tipo">Tipo de documento</x-input-label>
                        <x-select id="tipo" name="tipo" required class="mt-1">
                            @foreach (\App\Models\ReservaDocumento::TIPOS as $tipo)
                                <option value="{{ $tipo }}" @selected(old('tipo') === $tipo)>{{ \App\Models\ReservaDocumento::ROTULOS[$tipo] }}</option>
                            @endforeach
                        </x-select>
                    </div>

                    <div>
                        <x-input-label for="arquivo">Arquivo</x-input-label>
                        <input id="arquivo" type="file" name="arquivo" accept=".pdf,.jpg,.jpeg,.png" required
                            class="mt-1 block w-full text-sm text-slate-700 file:mr-4 file:rounded-lg file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-sm file:font-medium file:text-white hover:file:bg-slate-800">
                    </div>

                    <x-button type="submit" class="w-full">Enviar documento</x-button>
                </form>
            </x-card>

            <p class="mt-4 text-xs text-slate-500">Enviar um documento de um tipo já recebido substitui o arquivo anterior.</p>
        @endif
    </div>
@endsection
