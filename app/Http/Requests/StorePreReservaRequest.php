<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Servicio;
use App\Rules\TurnstileRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePreReservaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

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
            'codigo_apostilla'        => strtoupper(trim((string) $this->codigo_apostilla)),
            'fecha_emision_apostilla' => trim((string) $this->fecha_emision_apostilla),
        ]);
    }

    public function rules(): array
    {
        $requiereCodigo = $this->servicioRequiereCodigoExterno();

        return [
            'cf-turnstile-response' => [
                'required',
                'string',
                new TurnstileRule(),
            ],

            'sucursal_id' => [
                'nullable',
                'integer',
                'exists:sucursales,id',
            ],

            'servicio_id' => [
                'required',
                'integer',
                Rule::exists('servicios', 'id')->where('activo', 1),
            ],

            'fecha' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
            ],

            'codigo_apostilla' => [
                Rule::requiredIf($requiereCodigo),
                'nullable',
                'string',
                'max:50',
                'regex:/^[A-Z0-9\-]+$/',
            ],

            'fecha_emision_apostilla' => [
                Rule::requiredIf($requiereCodigo),
                'nullable',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],

            'tipo_documento_id' => [
                'required',
                'integer',
                Rule::exists('tipo_documentos', 'id')->where('activo', 1),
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
                'regex:/^[A-Za-z0-9]+$/',
            ],

            'nombre' => [
                'required',
                'string',
                'max:100',
                'regex:/^[\pL\s\'\-]+$/u',
            ],

            'apellido_paterno' => [
                'required',
                'string',
                'max:100',
                'regex:/^[\pL\s\'\-]+$/u',
            ],

            'apellido_materno' => [
                'nullable',
                'string',
                'max:100',
                'regex:/^[\pL\s\'\-]+$/u',
            ],

            'email' => [
                'required',
                'email:rfc',
                'max:150',
            ],

            'tipo_persona_id' => [
                'required',
                'integer',
                Rule::exists('tipos_personas', 'id')->where('activo', 1),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'cf-turnstile-response.required' => 'Por favor, complete el desafío de seguridad (Captcha).',

            'servicio_id.required' => 'Debe seleccionar un servicio.',
            'servicio_id.exists'   => 'El servicio seleccionado no existe o no se encuentra disponible.',

            'fecha.required'       => 'Debe seleccionar una fecha.',
            'fecha.date_format'    => 'La fecha no tiene un formato válido.',
            'fecha.after_or_equal' => 'La fecha no puede ser anterior al día de hoy.',

            'codigo_apostilla.required' => 'Debe ingresar el código de verificación de apostilla.',
            'codigo_apostilla.max'      => 'El código de verificación no puede exceder los 50 caracteres.',
            'codigo_apostilla.regex'    => 'El código de verificación contiene caracteres no permitidos.',

            'fecha_emision_apostilla.required'        => 'Debe ingresar la fecha de emisión del código.',
            'fecha_emision_apostilla.date_format'     => 'La fecha de emisión no tiene un formato válido.',
            'fecha_emision_apostilla.before_or_equal' => 'La fecha de emisión del código no puede ser futura.',

            'tipo_documento_id.required' => 'Debe seleccionar el tipo de documento.',
            'tipo_documento_id.exists'   => 'El tipo de documento seleccionado no es válido.',

            'ci.required' => 'Debe ingresar el número de documento.',
            'ci.regex'    => 'El número de documento contiene caracteres no permitidos.',
            'ci_ext.regex' => 'El complemento solo puede contener letras y números.',

            'nombre.required' => 'Debe ingresar el nombre.',
            'nombre.regex'    => 'El nombre contiene caracteres no permitidos.',

            'apellido_paterno.required' => 'Debe ingresar el apellido paterno.',
            'apellido_paterno.regex'    => 'El apellido paterno contiene caracteres no permitidos.',

            'apellido_materno.regex' => 'El apellido materno contiene caracteres no permitidos.',

            'email.required' => 'Debe ingresar un correo electrónico.',
            'email.email'    => 'El correo electrónico no tiene un formato válido.',

            'tipo_persona_id.required' => 'Debe seleccionar el tipo de atención.',
            'tipo_persona_id.exists'   => 'El tipo de atención seleccionado no es válido.',
        ];
    }

    public function attributes(): array
    {
        return [
            'cf-turnstile-response'   => 'verificación de seguridad',
            'servicio_id'             => 'servicio',
            'tipo_documento_id'       => 'tipo de documento',
            'ci'                      => 'documento de identidad',
            'ci_ext'                  => 'extensión',
            'apellido_paterno'        => 'apellido paterno',
            'apellido_materno'        => 'apellido materno',
            'codigo_apostilla'        => 'código de verificación de apostilla',
            'fecha_emision_apostilla' => 'fecha de emisión del código',
            'tipo_persona_id'         => 'tipo de atención',
        ];
    }

    private function servicioRequiereCodigoExterno(): bool
    {
        $id = (int) $this->servicio_id;
        if ($id <= 0) {
            return false;
        }

        $servicio = Servicio::find($id);
        if ($servicio !== null) {
            return (bool) $servicio->requiere_codigo_externo;
        }

        return $id === Servicio::ID_APOSTILLADO;
    }
}
