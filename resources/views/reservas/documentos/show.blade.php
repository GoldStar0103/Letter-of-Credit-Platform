@extends('layouts.app')

@section('title', 'Envio de documentos')

@section('content')
    <div class="mx-auto max-w-lg">
        <h1 class="mb-2 text-2xl font-semibold">Envio de documentos</h1>
        <p class="mb-6 text-sm text-gray-600">Envie os documentos abaixo para dar andamento à sua reserva. Aceitamos PDF, JPG ou PNG, até 10MB por arquivo.</p>

        @if ($reserva->status !== 'ativa')
            <div class="mb-6 rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
                Esta reserva não está mais ativa. Não é possível enviar novos documentos.
            </div>
        @endif

        <ul class="mb-6 divide-y divide-gray-200 rounded-md border border-gray-200 bg-white">
            @foreach (\App\Models\ReservaDocumento::TIPOS as $tipo)
                <li class="flex items-center justify-between px-4 py-3 text-sm">
                    <span>{{ \App\Models\ReservaDocumento::ROTULOS[$tipo] }}</span>
                    @if (in_array($tipo, $enviados, true))
                        <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800">recebido</span>
                    @else
                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">pendente</span>
                    @endif
                </li>
            @endforeach
        </ul>

        @if ($reserva->status === 'ativa')
            @if ($errors->any())
                <div class="mb-4 rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
                    @foreach ($errors->all() as $erro)
                        <p>{{ $erro }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('reservas.documentos.store', $token) }}" enctype="multipart/form-data" class="space-y-4 rounded-md border border-gray-200 bg-white p-4">
                @csrf

                <div>
                    <label for="tipo" class="block text-sm font-medium text-gray-700">Tipo de documento</label>
                    <select id="tipo" name="tipo" required class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                        @foreach (\App\Models\ReservaDocumento::TIPOS as $tipo)
                            <option value="{{ $tipo }}" @selected(old('tipo') === $tipo)>{{ \App\Models\ReservaDocumento::ROTULOS[$tipo] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="arquivo" class="block text-sm font-medium text-gray-700">Arquivo</label>
                    <input id="arquivo" type="file" name="arquivo" accept=".pdf,.jpg,.jpeg,.png" required class="mt-1 block w-full text-sm text-gray-700">
                </div>

                <button type="submit" class="w-full rounded-md bg-gray-900 px-4 py-2 text-sm text-white hover:bg-gray-800">Enviar documento</button>
            </form>

            <p class="mt-4 text-xs text-gray-500">Enviar um documento de um tipo já recebido substitui o arquivo anterior.</p>
        @endif
    </div>
@endsection
