<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Servicio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdminReservaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->hasRole('Administrador'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nombre'                  => trim((string) $this->nombre),
            'apellido_paterno'        => trim((string) $this->apellido_paterno),
            'apellido_materno'        => trim((string) $this->apellido_materno),
            'ci'                      => strtoupper(trim((string) $this->ci)),
            'ci_ext'                  => strtoupper(trim((string) $this->ci_ext)),
            'email'                   => $this->filled('email') ? strtolower(trim((string) $this->email)) : null,
            'fecha'                   => trim((string) $this->fecha),
            'codigo_apostilla'        => $this->filled('codigo_apostilla') ? strtoupper(trim((string) $this->codigo_apostilla)) : null,
            'fecha_emision_apostilla' => $this->filled('fecha_emision_apostilla') ? trim((string) $this->fecha_emision_apostilla) : null,
        ]);
    }

    public function rules(): array
    {
        $requiereCodigo = $this->servicioRequiereCodigoExterno();

        return [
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
                'nullable',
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
            'servicio_id.required'                    => 'Seleccione el servicio o procedimiento.',
            'servicio_id.exists'                      => 'El servicio seleccionado no está habilitado.',
            'fecha.required'                          => 'Seleccione la fecha de reserva.',
            'fecha.after_or_equal'                    => 'La fecha no puede ser anterior a hoy.',
            'codigo_apostilla.required'               => 'Este trámite exige el código de verificación externo.',
            'codigo_apostilla.regex'                  => 'El código externo solo admite letras, números y guiones.',
            'fecha_emision_apostilla.required'        => 'Ingrese la fecha de emisión del código externo.',
            'fecha_emision_apostilla.before_or_equal' => 'La fecha de emisión no puede ser futura.',
            'tipo_documento_id.required'              => 'Seleccione el tipo de documento.',
            'ci.required'                             => 'Ingrese el número de documento.',
            'ci.regex'                                => 'El documento contiene caracteres no permitidos.',
            'ci_ext.regex'                            => 'El complemento solo admite letras y números.',
            'nombre.required'                         => 'Ingrese el nombre del ciudadano.',
            'nombre.regex'                            => 'El nombre contiene caracteres no permitidos.',
            'apellido_paterno.required'               => 'Ingrese el apellido paterno.',
            'apellido_paterno.regex'                  => 'El apellido paterno contiene caracteres no permitidos.',
            'apellido_materno.regex'                  => 'El apellido materno contiene caracteres no permitidos.',
            'email.email'                             => 'El correo electrónico no tiene un formato válido.',
            'tipo_persona_id.required'                => 'Seleccione la prioridad o categoría de atención.',
        ];
    }

    private function servicioRequiereCodigoExterno(): bool
    {
        $id = (int) $this->servicio_id;
        if ($id <= 0) {
            return false;
        }

        $servicio = Servicio::find($id);

        return $servicio !== null ? (bool) $servicio->requiere_codigo_externo : false;
    }
}
