<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Senha é obrigatória só na criação — na edição, deixar em branco
     * mantém a senha atual.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($this->route('usuario'))],
            'password' => [$this->isMethod('post') ? 'required' : 'nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in(['admin', 'corretor'])],
            // Mesmo limite de 5% aplicado à comissão de cada reserva (ver
            // ReservarItemRequest) — não teria sentido sugerir um padrão
            // acima do que o sistema aceita.
            'comissao_padrao' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'categoria_interesse_id' => ['nullable', 'integer', 'exists:categorias,id'],
        ];
    }
}
