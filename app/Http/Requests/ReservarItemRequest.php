<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReservarItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::in(['carta', 'juncao'])],
            'id' => ['required', 'integer'],
            // Comissão do corretor: 0% a 5% sobre o crédito, confirmado pelo cliente.
            'comissao_pct' => ['required', 'numeric', 'min:0', 'max:5'],
        ];
    }
}
