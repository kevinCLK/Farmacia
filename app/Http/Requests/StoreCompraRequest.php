<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompraRequest extends FormRequest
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
            'compr_cantidad' => 'required|integer|min:1',
            'compr_precio_unitario' => 'required|numeric|min:0',
            'compr_total' => 'required|numeric|min:0',
            'idclientes' => [
                'required',
                'integer',
                Rule::exists('clientes', 'id')->whereNull('deleted_at'),
            ],
            'idproductos' => [
                'required',
                'integer',
                Rule::exists('productos', 'id')->where('prod_estado', 'ACTIVO')->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'compr_cantidad.required' => 'La cantidad es obligatoria.',
            'compr_cantidad.integer' => 'La cantidad debe ser un número entero.',
            'compr_cantidad.min' => 'La cantidad debe ser mayor a cero.',
            'compr_precio_unitario.required' => 'El precio unitario es obligatorio.',
            'compr_precio_unitario.numeric' => 'El precio unitario debe ser un número válido.',
            'compr_precio_unitario.min' => 'El precio unitario no puede ser negativo.',
            'compr_total.required' => 'El total es obligatorio.',
            'compr_total.numeric' => 'El total debe ser un número válido.',
            'compr_total.min' => 'El total no puede ser negativo.',
            'idclientes.required' => 'El cliente es obligatorio.',
            'idclientes.exists' => 'El cliente seleccionado no existe.',
            'idproductos.required' => 'El producto es obligatorio.',
            'idproductos.exists' => 'El producto seleccionado no existe o no está activo.',
        ];
    }
}
