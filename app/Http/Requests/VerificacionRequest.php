<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;

class VerificacionRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'alt_id' => 'required|exists:alternativas,id',
            'vpn'    => 'nullable|numeric',
            'tir'    => 'nullable|numeric',
            'caue'   => 'nullable|numeric',
            'bc'     => 'nullable|numeric',
            'nota'   => 'nullable|string|max:1500',
        ];
    }
}
