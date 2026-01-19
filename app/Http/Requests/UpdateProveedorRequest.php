<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProveedorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $proveedorId = $this->route('proveedor') ?? $this->input('id');

        return [
            'pro_nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('proveedores', 'pro_nombre')
                    ->ignore($proveedorId)
                    ->whereNull('deleted_at'),
            ],
            'pro_email' => [
                'required',
                'email',
                Rule::unique('proveedores', 'pro_email')
                    ->ignore($proveedorId)
                    ->whereNull('deleted_at'),
            ],
            'pro_telefono' => 'required|string|max:20',
            'pro_direccion' => 'required|string|max:255',
            'laboratorios_id' => [
                'required',
                'integer',
                Rule::exists('laboratorios', 'id')->where('la_estado', 'ACTIVO')->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'pro_nombre.required' => 'El nombre del proveedor es obligatorio.',
            'pro_nombre.unique' => 'Este nombre de proveedor ya está en uso.',
            'pro_nombre.max' => 'El nombre no puede exceder 255 caracteres.',
            'pro_email.required' => 'El email es obligatorio.',
            'pro_email.email' => 'El email debe ser válido.',
            'pro_email.unique' => 'Este email ya está registrado para otro proveedor.',
            'pro_telefono.required' => 'El teléfono es obligatorio.',
            'pro_telefono.max' => 'El teléfono no puede exceder 20 caracteres.',
            'pro_direccion.required' => 'La dirección es obligatoria.',
            'pro_direccion.max' => 'La dirección no puede exceder 255 caracteres.',
            'laboratorios_id.required' => 'El laboratorio es obligatorio.',
            'laboratorios_id.exists' => 'El laboratorio seleccionado no existe o no está activo.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'pro_nombre' => mb_strtoupper($this->pro_nombre ?? '', 'utf-8'),
        ]);
    }
}
