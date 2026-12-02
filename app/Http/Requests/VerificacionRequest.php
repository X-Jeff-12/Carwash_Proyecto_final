<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;

class VerificacionRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'alt_id' => 'required|exists:alternativas,id',
            'vpn'    => 'nullable|numeric|decimal:0,2',
            'tir'    => 'nullable|numeric|decimal:0,2',
            'caue'   => 'nullable|numeric|decimal:0,2',
            'bc'     => 'nullable|numeric|decimal:0,2',
            'nota'   => 'nullable|string|max:1500',
            'notas'  => 'nullable|array:vpn,tir,caue,bc',
            'notas.*' => 'nullable|string|max:1500',
        ];
    }
}
