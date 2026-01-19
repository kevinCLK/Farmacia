<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLaboratorioRequest extends FormRequest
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
        return [
            'la_nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('laboratorios', 'la_nombre')->whereNull('deleted_at'),
            ],
            'la_descripcion' => 'nullable|string|max:500',
            'la_email' => 'nullable|email|max:100',
            'la_telefono' => 'nullable|string|max:20',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'la_nombre.required' => 'El nombre del laboratorio es obligatorio.',
            'la_nombre.unique' => 'Este laboratorio ya existe.',
            'la_nombre.max' => 'El nombre no puede exceder 255 caracteres.',
            'la_email.email' => 'El email debe ser válido.',
            'la_telefono.max' => 'El teléfono no puede exceder 20 caracteres.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'la_nombre' => mb_strtoupper($this->la_nombre ?? '', 'utf-8'),
        ]);
    }
}
