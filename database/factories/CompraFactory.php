<?php

namespace Database\Factories;

use App\Models\Compra;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Categoria;
use App\Models\Presentacione;
use App\Models\Proveedore;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompraFactory extends Factory
{
    protected $model = Compra::class;

    public function definition(): array
    {
        $precioUnitario = $this->faker->randomFloat(2, 5, 50);
        $cantidad = $this->faker->numberBetween(1, 20);
        $subtotal = $precioUnitario * $cantidad;
        $impuesto = $subtotal * 0.10;
        $total = $subtotal + $impuesto;

            return [
                'idcliente' => Cliente::factory(),
                'idproductos' => Producto::factory(),
                'idcategoria' => Categoria::factory(),
                'idpresentacione' => Presentacione::factory(),
                'idproveedore' => Proveedore::factory(),
                'co_cantidad' => $cantidad,
                'co_precio_total' => $total,
                'fecha_hora' => $this->faker->dateTime(),
            ];
    }

    public function completada(): Factory
    {
        return $this->state(fn (array $attributes) => [
            'estado' => 'COMPLETADA',
        ]);
    }

    public function anulada(): Factory
    {
        return $this->state(fn (array $attributes) => [
            'estado' => 'ANULADA',
        ]);
    }
}
