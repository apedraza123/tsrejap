<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Servicio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePreReservaRequest extends FormRequest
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
            'nombre'                  => trim((string) $this->nombre),
            'apellido_paterno'        => trim((string) $this->apellido_paterno),
            'apellido_materno'        => trim((string) $this->apellido_materno),
            'ci'                      => strtoupper(trim((string) $this->ci)),
            'ci_ext'                  => strtoupper(trim((string) $this->ci_ext)),
            'email'                   => strtolower(trim((string) $this->email)),
            'fecha'                   => trim((string) $this->fecha),

            // Datos de Apostilla
            'codigo_apostilla'        => strtoupper(trim((string) $this->codigo_apostilla)),
            'fecha_emision_apostilla' => trim((string) $this->fecha_emision_apostilla),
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
            | Servicio
            |--------------------------------------------------------------------------
            */

            'servicio_id' => [
                'required',
                'integer',
                'exists:servicios,id',
            ],

            /*
            |--------------------------------------------------------------------------
            | Fecha de Reserva
            |--------------------------------------------------------------------------
            */

            'fecha' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
            ],

            /*
            |--------------------------------------------------------------------------
            | Datos de Apostilla
            |--------------------------------------------------------------------------
            |
            | Solo son obligatorios para el servicio Apostillado.
            |
            */

            'codigo_apostilla' => [
                Rule::requiredIf(fn () => (int) $this->servicio_id === Servicio::ID_APOSTILLADO),
                'nullable',
                'string',
                'max:50',
            ],

            'fecha_emision_apostilla' => [
                Rule::requiredIf(fn () => (int) $this->servicio_id === Servicio::ID_APOSTILLADO),
                'nullable',
                'date',
            ],

            /*
            |--------------------------------------------------------------------------
            | Documento de Identidad
            |--------------------------------------------------------------------------
            */

            'tipo_documento_id' => [
                'required',
                'integer',
                'exists:tipo_documentos,id',
            ],

            'ci' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Za-z0-9\-]+$/',
            ],

            'ci_ext' => [
                'nullable',
                'string',
                'max:10',
            ],

            /*
            |--------------------------------------------------------------------------
            | Datos Personales
            |--------------------------------------------------------------------------
            */

            'nombre' => [
                'required',
                'string',
                'max:100',
                'regex:/^[\pL\s]+$/u',
            ],

            'apellido_paterno' => [
                'required',
                'string',
                'max:100',
                'regex:/^[\pL\s]+$/u',
            ],

            'apellido_materno' => [
                'nullable',
                'string',
                'max:100',
                'regex:/^[\pL\s]+$/u',
            ],

            /*
            |--------------------------------------------------------------------------
            | Correo Electrónico
            |--------------------------------------------------------------------------
            */

            'email' => [
                'required',
                'email:rfc',
                'max:150',
            ],
            'tipo_persona_id' => [
             'required',
            'integer',
            'exists:tipos_personas,id',
            ],
        ];
    }

    /**
     * Mensajes personalizados.
     */
    public function messages(): array
    {
        return [

            'servicio_id.required' => 'Debe seleccionar un servicio.',
            'servicio_id.exists'   => 'El servicio seleccionado no existe.',

            'fecha.required'       => 'Debe seleccionar una fecha.',
            'fecha.date_format'    => 'La fecha no tiene un formato válido.',
            'fecha.after_or_equal' => 'La fecha no puede ser anterior al día de hoy.',

            'codigo_apostilla.required' => 'Debe ingresar el código de verificación de apostilla.',
            'codigo_apostilla.max'      => 'El código de verificación no puede exceder los 50 caracteres.',

            'fecha_emision_apostilla.required' => 'Debe ingresar la fecha de emisión del código.',
            'fecha_emision_apostilla.date'     => 'La fecha de emisión no tiene un formato válido.',

            'tipo_documento_id.required' => 'Debe seleccionar el tipo de documento.',
            'tipo_documento_id.exists'   => 'El tipo de documento seleccionado no es válido.',

            'ci.required' => 'Debe ingresar el número de documento.',
            'ci.regex'    => 'El número de documento contiene caracteres no permitidos.',

            'nombre.required' => 'Debe ingresar el nombre.',
            'nombre.regex'    => 'El nombre solo puede contener letras y espacios.',

            'apellido_paterno.required' => 'Debe ingresar el apellido paterno.',
            'apellido_paterno.regex'    => 'El apellido paterno solo puede contener letras y espacios.',

            'apellido_materno.regex' => 'El apellido materno solo puede contener letras y espacios.',

            'email.required' => 'Debe ingresar un correo electrónico.',
            'email.email'    => 'El correo electrónico no tiene un formato válido.',
            
            'tipo_persona_id.required' => 'Debe seleccionar el tipo de atención.',
'tipo_persona_id.exists'   => 'El tipo de atención seleccionado no es válido.',
        ];
    }

    /**
     * Nombres amigables para los atributos.
     */
    public function attributes(): array
    {
        return [
            'servicio_id'             => 'servicio',
            'tipo_documento_id'       => 'tipo de documento',
            'ci'                      => 'documento de identidad',
            'ci_ext'                  => 'extensión',
            'apellido_paterno'        => 'apellido paterno',
            'apellido_materno'        => 'apellido materno',
            'codigo_apostilla'        => 'código de verificación de apostilla',
            'fecha_emision_apostilla' => 'fecha de emisión del código',
            'tipo_persona_id' => 'tipo de atención',
        ];
    }
}