<?php
namespace App\Http\Requests;
use App\Models\Fuente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FuenteRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'tipo'        => ['required', Rule::in(array_keys(Fuente::TIPOS))],
            'descripcion' => 'required|string|max:1500',
            'referencia'  => 'required|string|max:500',
            'fecha'       => 'nullable|date',
            'anexo'       => 'nullable|string|max:100',
            'url'         => 'nullable|url:http,https|max:2048',
            'importe'     => 'nullable|numeric|decimal:0,2|min:0|max:1000000000',
            'archivo'     => 'required_if:tipo,'.Fuente::AUTORIZACION.'|nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:5120',
        ];
    }
    public function messages(): array {
        return [
            'tipo.required'        => 'Selecciona el tipo de evidencia.',
            'descripcion.required' => 'Describe la evidencia.',
            'referencia.required'  => 'Indica la referencia (persona o documento).',
            'archivo.max'          => 'El archivo no puede superar 5 MB.',
        ];
    }
}
