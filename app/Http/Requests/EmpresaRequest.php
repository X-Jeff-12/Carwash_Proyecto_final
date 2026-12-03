<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EmpresaRequest extends FormRequest
{
    protected $errorBag = 'negocio';

    public function rules(): array
    {
        return [
            'empresa' => 'required|string|max:150',
            'propietario' => 'nullable|string|max:150',
            'giro' => 'nullable|string|max:255',
            'contacto' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return ['empresa.required' => 'El nombre de la empresa es obligatorio.'];
    }
}
