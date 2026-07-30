<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ValidarOtpRequest extends FormRequest
{
    /**
     * Determina si el usuario está autorizado.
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
            'uuid' => trim((string) $this->uuid),
            'otp'  => trim((string) $this->otp),
        ]);
    }

    /**
     * Reglas de validación aplicadas a la petición.
     */
    public function rules(): array
    {
        return [
            'uuid' => [
                'required',
                'uuid',
            ],
            
            'otp' => [
                'required',
                'string',
                'regex:/^[0-9]{6}$/',
            ],
        ];
    }

    /**
     * Mensajes de validación en español.
     */
    public function messages(): array
    {
        return [
            'uuid.required' => 'El identificador de la solicitud es obligatorio.',
            'uuid.uuid'     => 'El formato del identificador no es válido.',
            
            'otp.required' => 'Debes ingresar el código de seguridad.',
            'otp.string'   => 'El código de seguridad no es válido.',
            'otp.regex'    => 'El código de seguridad debe tener exactamente 6 números.',
        ];
    }

    /**
     * Nombres amigables para los atributos.
     */
    public function attributes(): array
    {
        return [
            'uuid' => 'identificador de la solicitud',
            'otp'  => 'código de seguridad',
        ];
    }
}