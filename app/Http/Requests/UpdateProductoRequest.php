<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductoRequest extends FormRequest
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
        $productoId = $this->route('producto') ?? $this->input('idproducto');

        return [
            'prod_nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('productos', 'prod_nombre')
                    ->ignore($productoId)
                    ->whereNull('deleted_at'),
            ],
            'prod_cantidad' => 'required|integer|min:0',
            'prod_precio_compra' => 'required|numeric|min:0',
            'prod_precio_venta' => 'required|numeric|min:0|gte:prod_precio_compra',
            'prod_fecha_vencimiento' => 'required|date|after:today',
            'Categoria' => [
                'required',
                'integer',
                Rule::exists('categorias', 'id')->where('ca_estado', 'ACTIVO')->whereNull('deleted_at'),
            ],
            'Presentacion' => [
                'required',
                'integer',
                Rule::exists('presentaciones', 'id')->where('pre_estado', 'ACTIVO')->whereNull('deleted_at'),
            ],
            'idproveedore' => [
                'required',
                'integer',
                Rule::exists('proveedores', 'id')->where('pro_estado', 'ACTIVO')->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'prod_nombre.required' => 'El nombre del producto es obligatorio.',
            'prod_nombre.unique' => 'Este nombre de producto ya está en uso.',
            'prod_nombre.max' => 'El nombre no puede exceder 255 caracteres.',
            'prod_cantidad.required' => 'La cantidad es obligatoria.',
            'prod_cantidad.integer' => 'La cantidad debe ser un número entero.',
            'prod_cantidad.min' => 'La cantidad no puede ser negativa.',
            'prod_precio_compra.required' => 'El precio de compra es obligatorio.',
            'prod_precio_compra.numeric' => 'El precio de compra debe ser un número válido.',
            'prod_precio_compra.min' => 'El precio de compra no puede ser negativo.',
            'prod_precio_venta.required' => 'El precio de venta es obligatorio.',
            'prod_precio_venta.numeric' => 'El precio de venta debe ser un número válido.',
            'prod_precio_venta.min' => 'El precio de venta no puede ser negativo.',
            'prod_precio_venta.gte' => 'El precio de venta debe ser mayor o igual al precio de compra.',
            'prod_fecha_vencimiento.required' => 'La fecha de vencimiento es obligatoria.',
            'prod_fecha_vencimiento.date' => 'La fecha de vencimiento no es válida.',
            'prod_fecha_vencimiento.after' => 'La fecha de vencimiento debe ser una fecha futura.',
            'Categoria.required' => 'La categoría es obligatoria.',
            'Categoria.exists' => 'La categoría seleccionada no existe o no está activa.',
            'Presentacion.required' => 'La presentación es obligatoria.',
            'Presentacion.exists' => 'La presentación seleccionada no existe o no está activa.',
            'idproveedore.required' => 'El proveedor es obligatorio.',
            'idproveedore.exists' => 'El proveedor seleccionado no existe o no está activo.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'prod_nombre' => mb_strtoupper($this->prod_nombre ?? '', 'utf-8'),
            'prod_cantidad' => (int) ($this->prod_cantidad ?? 0),
        ]);
    }
}
