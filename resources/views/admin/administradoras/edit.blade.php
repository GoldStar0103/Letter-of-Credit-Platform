@extends('layouts.app')

@section('title', 'Editar administradora')

@section('content')
    <x-page-header title="Editar administradora" :subtitle="$administradora->nome" />

    @if ($errors->any())
        <x-alert tone="error" class="mb-4">
            @foreach ($errors->all() as $erro)
                <p>{{ $erro }}</p>
            @endforeach
        </x-alert>
    @endif

    <form method="POST" action="{{ route('admin.administradoras.update', $administradora) }}" class="space-y-8">
        @csrf
        @method('PUT')

        <x-card class="max-w-lg space-y-4 p-6">
            <x-field label="Nome" name="nome" :value="old('nome', $administradora->nome)" required />

            <x-field label="Link do documento de regras" name="regras_url" type="url" :value="old('regras_url', $administradora->regras_url)" />

            <x-field label="Caminho do logo (opcional)" name="logo_path" :value="old('logo_path', $administradora->logo_path)" />

            <x-field label="Taxa de transferência (%)" name="taxa_transferencia_pct" type="number" step="0.01" min="0" max="100" :value="old('taxa_transferencia_pct', $administradora->taxa_transferencia_pct)" required />
        </x-card>

        <div>
            <h2 class="mb-2 text-lg font-semibold text-slate-900">Regras de Imóveis</h2>
            <p class="mb-3 text-sm text-slate-600">Marque os usos que esta administradora aceita para cartas de Imóveis.</p>

            <x-card class="grid grid-cols-1 gap-2 p-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (\App\Models\AdministradoraImovelRegra::SUBTIPOS as $subtipo)
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="imovel[{{ $subtipo }}]" value="1"
                            class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-2 focus:ring-slate-900/20" @checked($imovelRegras->get($subtipo)?->aceita)>
                        {{ str($subtipo)->replace('_', ' ')->ucfirst() }}
                    </label>
                @endforeach
            </x-card>
        </div>

        <div>
            <h2 class="mb-2 text-lg font-semibold text-slate-900">Regras de Veículos</h2>
            <p class="mb-3 text-sm text-slate-600">Marque os bens que podem ser alienados usando a carta de Veículos desta administradora.</p>

            <x-card class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th class="px-4 py-2">Subtipo</th>
                            <th class="px-4 py-2">Aceita</th>
                            <th class="px-4 py-2">Limite ano fabricação</th>
                            <th class="px-4 py-2">Apenas novos</th>
                            <th class="px-4 py-2">Garantia extra</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach (\App\Models\AdministradoraVeiculoRegra::SUBTIPOS as $subtipo)
                            @php $regra = $veiculoRegras->get($subtipo); @endphp
                            <tr class="transition-colors hover:bg-slate-50/70">
                                <td class="px-4 py-2">{{ str($subtipo)->replace('_', ' ')->ucfirst() }}</td>
                                <td class="px-4 py-2">
                                    <input type="checkbox" name="veiculo[{{ $subtipo }}][aceita]" value="1"
                                        class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-2 focus:ring-slate-900/20" @checked($regra?->aceita)>
                                </td>
                                <td class="px-4 py-2">
                                    <input type="number" min="1900" max="2100" name="veiculo[{{ $subtipo }}][limite_ano_fabricacao]"
                                        value="{{ $regra?->limite_ano_fabricacao }}" class="w-24 rounded-md border border-slate-300 px-2 py-1 focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-900/10">
                                </td>
                                <td class="px-4 py-2">
                                    <input type="checkbox" name="veiculo[{{ $subtipo }}][apenas_novos]" value="1"
                                        class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-2 focus:ring-slate-900/20" @checked($regra?->apenas_novos)>
                                </td>
                                <td class="px-4 py-2">
                                    <input type="checkbox" name="veiculo[{{ $subtipo }}][exige_garantia_extra]" value="1"
                                        class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-2 focus:ring-slate-900/20" @checked($regra?->exige_garantia_extra)>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-card>
        </div>

        <x-button type="submit">Salvar</x-button>
    </form>
@endsection
