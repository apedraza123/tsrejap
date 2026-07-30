<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BuscarConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            // CAMBIO VITAL: Ahora borramos solo lo que NO sea letra o número, 
            // y lo pasamos a mayúsculas. Así "HG3789323" se mantiene intacto.
            'ci'     => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $this->ci)),
            'ci_ext' => strtoupper(trim((string) $this->ci_ext)),
        ]);
    }

    public function rules(): array
    {
        return [
            // CAMBIO: Acepta letras y números, de 5 a 20 caracteres
            'ci'     => ['required', 'string', 'min:5', 'max:20', 'regex:/^[A-Z0-9]+$/'],
            'ci_ext' => ['nullable', 'string', 'max:5', 'regex:/^[A-Z0-9]*$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'ci.required'  => 'El número de documento es obligatorio.',
            'ci.min'       => 'El documento debe tener al menos 5 caracteres.',
            'ci.max'       => 'El documento no puede exceder los 20 caracteres.',
            'ci.regex'     => 'El documento solo puede contener letras y números.',
            'ci_ext.max'   => 'La extensión no puede exceder los 5 caracteres.',
            'ci_ext.regex' => 'La extensión solo puede contener letras y números.',
        ];
    }

    // DESCOMENTADO: Ahora, si la validación falla en AJAX,
    // enviará un JSON amigable para que tu SweetAlert lo muestre bonito.
    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        if ($this->expectsJson() || $this->ajax()) {
            $msg = $validator->errors()->first();
            throw new \Illuminate\Validation\ValidationException($validator, response()->json([
                'success' => false,
                'message' => $msg ?: 'Datos de búsqueda inválidos.',
            ], 200)); // Retorna 200 para que tu JS lo capture como un aviso, no como un error de servidor.
        }
        parent::failedValidation($validator);
    }
}