<?php

namespace App\Http\Requests;

use App\Models\ReservaDocumento;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReservaDocumentoStoreRequest extends FormRequest
{
    /**
     * Endpoint público: o acesso é controlado pelo token da reserva na URL,
     * não por login (ver brief: link enviado ao cliente final, que não tem
     * conta no sistema).
     */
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
            'tipo' => ['required', Rule::in(ReservaDocumento::TIPOS)],
            'arquivo' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }
}
