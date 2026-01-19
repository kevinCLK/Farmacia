<?php

namespace Database\Factories;

use App\Models\Producto;
use App\Models\Categoria;
use App\Models\Presentacione;
use App\Models\Proveedore;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductoFactory extends Factory
{
    protected $model = Producto::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $precioCompra = $this->faker->randomFloat(2, 5, 50);
        $precioVenta = $precioCompra + $this->faker->randomFloat(2, 1, 20);

        return [
            'prod_nombre' => $this->faker->sentence(3),
            'prod_precio_compra' => $precioCompra,
            'prod_precio_venta' => $precioVenta,
            'prod_cantidad' => $this->faker->numberBetween(1, 100),
            'prod_estado' => 'ACTIVO',
            'prod_fecha_reg' => $this->faker->date('Y-m-d'),
            'prod_fecha_vencimiento' => $this->faker->date('Y-m-d', '+2 years'),
            'idcategoria' => Categoria::factory(),
            'idpresentacione' => Presentacione::factory(),
            'idproveedore' => Proveedore::factory(),
        ];
    }

    /**
     * Indica que el producto debe estar activo
     */
    public function activo(): Factory
    {
        return $this->state(fn (array $attributes) => [
            'estado' => 'ACTIVO',
        ]);
    }

    /**
     * Indica que el producto debe estar inactivo
     */
    public function inactivo(): Factory
    {
        return $this->state(fn (array $attributes) => [
            'estado' => 'INACTIVO',
        ]);
    }

    /**
     * Indica que el producto tiene bajo stock
     */
    public function bajoStock(): Factory
    {
        return $this->state(fn (array $attributes) => [
            'prod_cantidad' => $this->faker->numberBetween(0, 5),
        ]);
    }

    /**
     * Indica que el producto está próximo a vencer
     */
    public function proximoAVencer(): Factory
    {
        return $this->state(fn (array $attributes) => [
            'prod_fecha_vencimiento' => $this->faker->dateTimeBetween('+1 day', '+10 days'),
        ]);
    }
}
