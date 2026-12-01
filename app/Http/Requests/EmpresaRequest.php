<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmpresaRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'empresa'               => 'required|string|max:150',
            'propietario'           => 'nullable|string|max:150',
            'giro'                  => 'nullable|string|max:255',
            'decision'              => 'nullable|string|max:500',
            'alternativas_txt'      => 'nullable|string|max:800',
            'periodo'               => 'nullable|string|max:100',
            'integrantes_contables' => 'nullable|string|max:500',
            'integrantes_sistemas'  => 'nullable|string|max:500',
            'resp_contable'         => 'nullable|string|max:150',
            'resp_economico'        => 'nullable|string|max:150',
            'resp_app'              => 'nullable|string|max:150',
            'contacto'              => 'nullable|string|max:255',
            'periodo_inicio'        => 'required|date_format:Y-m-d',
            'periodo_fin'           => 'required|date_format:Y-m-d|after_or_equal:periodo_inicio',
            'tmar'                  => 'required|numeric|decimal:0,2|min:0|max:100',
            'isr'                   => 'required|numeric|decimal:0,2|min:0|max:100',
            'metodo_dep'            => ['required', Rule::in(['lr', 'sda', 'ddb'])],
            'carta_firmada'         => 'required|in:0,1',
            'ingreso_bruto_estimado'=> 'nullable|numeric|decimal:0,2|min:0',
            'ingreso_mes_normal'    => 'nullable|numeric|decimal:0,2|min:0',
            'ingreso_incluye_aromas'=> 'nullable|in:si,no',
        ];
    }
    public function messages(): array {
        return [
            'empresa.required'       => 'El nombre de la empresa es obligatorio.',
            'periodo_inicio.required'=> 'Indica la fecha de inicio del periodo.',
            'periodo_fin.after_or_equal' => 'El fin del periodo debe ser igual o posterior al inicio.',
        ];
    }
}
