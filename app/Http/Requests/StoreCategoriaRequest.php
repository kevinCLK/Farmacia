<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoriaRequest extends FormRequest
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
            'ca_nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categorias', 'ca_nombre')->whereNull('deleted_at'),
            ],
            'ca_descripcion' => 'nullable|string|max:500',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'ca_nombre.required' => 'El nombre de la categoría es obligatorio.',
            'ca_nombre.unique' => 'Esta categoría ya existe.',
            'ca_nombre.max' => 'El nombre no puede exceder 255 caracteres.',
            'ca_descripcion.max' => 'La descripción no puede exceder 500 caracteres.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'ca_nombre' => mb_strtoupper($this->ca_nombre ?? '', 'utf-8'),
        ]);
    }
}
