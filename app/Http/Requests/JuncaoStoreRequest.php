<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class JuncaoStoreRequest extends FormRequest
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
            'carta_ids' => ['required', 'array', 'min:2'],
            'carta_ids.*' => ['integer', 'distinct', 'exists:cartas,id'],
        ];
    }
}
