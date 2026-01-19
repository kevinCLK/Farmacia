<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClienteRequest extends FormRequest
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
        $clienteId = $this->route('cliente') ?? $this->input('id');

        return [
            'cli_nombre' => 'required|string|max:100',
            'cli_apellido' => 'required|string|max:100',
            'cli_email' => [
                'required',
                'email',
                Rule::unique('clientes', 'cli_email')
                    ->ignore($clienteId)
                    ->whereNull('deleted_at'),
            ],
            'cli_telefono' => 'required|string|max:20',
            'cli_direccion' => 'required|string|max:255',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'cli_nombre.required' => 'El nombre del cliente es obligatorio.',
            'cli_nombre.max' => 'El nombre no puede exceder 100 caracteres.',
            'cli_apellido.required' => 'El apellido del cliente es obligatorio.',
            'cli_apellido.max' => 'El apellido no puede exceder 100 caracteres.',
            'cli_email.required' => 'El email es obligatorio.',
            'cli_email.email' => 'El email debe ser válido.',
            'cli_email.unique' => 'Este email ya está registrado.',
            'cli_telefono.required' => 'El teléfono es obligatorio.',
            'cli_telefono.max' => 'El teléfono no puede exceder 20 caracteres.',
            'cli_direccion.required' => 'La dirección es obligatoria.',
            'cli_direccion.max' => 'La dirección no puede exceder 255 caracteres.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'cli_nombre' => mb_strtoupper($this->cli_nombre ?? '', 'utf-8'),
            'cli_apellido' => mb_strtoupper($this->cli_apellido ?? '', 'utf-8'),
        ]);
    }
}
