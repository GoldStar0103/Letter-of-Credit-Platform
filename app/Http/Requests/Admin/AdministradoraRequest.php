<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdministradoraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * As regras de imóvel/veículo (checkboxes por subtipo) não entram aqui:
     * o controller só lê as chaves que ele mesmo desenhou no formulário
     * (ver AdministradoraImovelRegra::SUBTIPOS / VeiculoRegra::SUBTIPOS),
     * então não há entrada de usuário "livre" pra validar ali.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255', Rule::unique('administradoras', 'nome')->ignore($this->route('administradora'))],
            'logo_path' => ['nullable', 'string', 'max:255'],
            'regras_url' => ['nullable', 'url', 'max:255'],
            'taxa_transferencia_pct' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
