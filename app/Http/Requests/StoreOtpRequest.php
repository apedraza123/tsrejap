<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOtpRequest extends FormRequest
{
    /**
     * Determina si el usuario está autorizado
     * para realizar esta solicitud.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normaliza los datos antes de validarlos.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'codigo' => trim((string) $this->codigo),
        ]);
    }

    /**
     * Reglas de validación.
     */
    public function rules(): array
    {
        return [

            /*
            |--------------------------------------------------------------------------
            | Código OTP
            |--------------------------------------------------------------------------
            */

            'codigo' => [
                'required',
                'digits:6',
            ],

        ];
    }

    /**
     * Mensajes personalizados.
     */
    public function messages(): array
    {
        return [

            'codigo.required' => 'Debe ingresar el código de verificación.',
            'codigo.digits'   => 'El código debe contener exactamente 6 dígitos.',

        ];
    }

    /**
     * Nombres amigables para los atributos.
     */
    public function attributes(): array
    {
        return [
            'codigo' => 'código de verificación',
        ];
    }
}