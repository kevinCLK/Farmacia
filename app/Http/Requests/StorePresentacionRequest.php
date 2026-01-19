<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePresentacionRequest extends FormRequest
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
            'pre_nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('presentaciones', 'pre_nombre')->whereNull('deleted_at'),
            ],
            'pre_descripcion' => 'nullable|string|max:500',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'pre_nombre.required' => 'El nombre de la presentación es obligatorio.',
            'pre_nombre.unique' => 'Esta presentación ya existe.',
            'pre_nombre.max' => 'El nombre no puede exceder 255 caracteres.',
            'pre_descripcion.max' => 'La descripción no puede exceder 500 caracteres.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'pre_nombre' => mb_strtoupper($this->pre_nombre ?? '', 'utf-8'),
        ]);
    }
}
