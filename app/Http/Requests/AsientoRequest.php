<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AsientoRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'fecha'       => 'required|date_format:Y-m-d',
            'descripcion' => 'required|string|max:2000',
            'tipo'        => ['required', Rule::in(['normal', 'ajuste', 'cierre'])],
            'nivel'       => ['required', Rule::in(array_keys(config('sic.niveles')))],
            'fuente_id'   => 'nullable|exists:fuentes,id',
            'cuenta'      => 'required|array|min:2',
            'cuenta.*'    => 'nullable|exists:cuentas,codigo',
            'debe'        => 'required|array',
            'debe.*'      => 'nullable|numeric|decimal:0,2|min:0',
            'haber'       => 'required|array',
            'haber.*'     => 'nullable|numeric|decimal:0,2|min:0',
        ];
    }
    public function messages(): array {
        return [
            'fecha.required'       => 'La fecha del asiento es obligatoria.',
            'descripcion.required' => 'Describe el hecho económico.',
            'cuenta.min'           => 'El asiento necesita al menos dos movimientos.',
        ];
    }
}
