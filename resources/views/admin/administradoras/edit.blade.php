@extends('layouts.app')

@section('title', 'Editar administradora')

@section('content')
    <h1 class="mb-6 text-2xl font-semibold">Editar administradora — {{ $administradora->nome }}</h1>

    @if ($errors->any())
        <div class="mb-4 rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
            @foreach ($errors->all() as $erro)
                <p>{{ $erro }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('admin.administradoras.update', $administradora) }}" class="space-y-8">
        @csrf
        @method('PUT')

        <div class="max-w-lg space-y-4 rounded-md border border-gray-200 bg-white p-4">
            <div>
                <label for="nome" class="block text-sm font-medium text-gray-700">Nome</label>
                <input id="nome" type="text" name="nome" value="{{ old('nome', $administradora->nome) }}" required
                    class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-400 focus:outline-none">
            </div>

            <div>
                <label for="regras_url" class="block text-sm font-medium text-gray-700">Link do documento de regras</label>
                <input id="regras_url" type="url" name="regras_url" value="{{ old('regras_url', $administradora->regras_url) }}"
                    class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-400 focus:outline-none">
            </div>

            <div>
                <label for="logo_path" class="block text-sm font-medium text-gray-700">Caminho do logo (opcional)</label>
                <input id="logo_path" type="text" name="logo_path" value="{{ old('logo_path', $administradora->logo_path) }}"
                    class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-400 focus:outline-none">
            </div>

            <div>
                <label for="taxa_transferencia_pct" class="block text-sm font-medium text-gray-700">Taxa de transferência (%)</label>
                <input id="taxa_transferencia_pct" type="number" step="0.01" min="0" max="100" name="taxa_transferencia_pct"
                    value="{{ old('taxa_transferencia_pct', $administradora->taxa_transferencia_pct) }}" required
                    class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-400 focus:outline-none">
            </div>
        </div>

        <div>
            <h2 class="mb-2 text-lg font-medium">Regras de Imóveis</h2>
            <p class="mb-3 text-sm text-gray-600">Marque os usos que esta administradora aceita para cartas de Imóveis.</p>

            <div class="grid grid-cols-1 gap-2 rounded-md border border-gray-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (\App\Models\AdministradoraImovelRegra::SUBTIPOS as $subtipo)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="imovel[{{ $subtipo }}]" value="1" @checked($imovelRegras->get($subtipo)?->aceita)>
                        {{ str($subtipo)->replace('_', ' ')->ucfirst() }}
                    </label>
                @endforeach
            </div>
        </div>

        <div>
            <h2 class="mb-2 text-lg font-medium">Regras de Veículos</h2>
            <p class="mb-3 text-sm text-gray-600">Marque os bens que podem ser alienados usando a carta de Veículos desta administradora.</p>

            <div class="overflow-x-auto rounded-md border border-gray-200 bg-white">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">
                        <tr>
                            <th class="px-4 py-2">Subtipo</th>
                            <th class="px-4 py-2">Aceita</th>
                            <th class="px-4 py-2">Limite ano fabricação</th>
                            <th class="px-4 py-2">Apenas novos</th>
                            <th class="px-4 py-2">Garantia extra</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach (\App\Models\AdministradoraVeiculoRegra::SUBTIPOS as $subtipo)
                            @php $regra = $veiculoRegras->get($subtipo); @endphp
                            <tr>
                                <td class="px-4 py-2">{{ str($subtipo)->replace('_', ' ')->ucfirst() }}</td>
                                <td class="px-4 py-2">
                                    <input type="checkbox" name="veiculo[{{ $subtipo }}][aceita]" value="1" @checked($regra?->aceita)>
                                </td>
                                <td class="px-4 py-2">
                                    <input type="number" min="1900" max="2100" name="veiculo[{{ $subtipo }}][limite_ano_fabricacao]"
                                        value="{{ $regra?->limite_ano_fabricacao }}" class="w-24 rounded-md border border-gray-300 px-2 py-1">
                                </td>
                                <td class="px-4 py-2">
                                    <input type="checkbox" name="veiculo[{{ $subtipo }}][apenas_novos]" value="1" @checked($regra?->apenas_novos)>
                                </td>
                                <td class="px-4 py-2">
                                    <input type="checkbox" name="veiculo[{{ $subtipo }}][exige_garantia_extra]" value="1" @checked($regra?->exige_garantia_extra)>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <button type="submit" class="rounded-md bg-gray-900 px-4 py-2 text-white hover:bg-gray-800">
            Salvar
        </button>
    </form>
@endsection
