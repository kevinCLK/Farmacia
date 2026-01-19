<?php

namespace Database\Factories;

use App\Models\Categoria;
use Illuminate\Database\Eloquent\Factories\Factory;

class CategoriaFactory extends Factory
{
    protected $model = Categoria::class;

    public function definition(): array
    {
        return [
            'ca_nombre' => $this->faker->unique()->word(),
            'ca_estado' => 'ACTIVO',
            'ca_fecha_reg' => $this->faker->date('Y-m-d'),
        ];
    }
}
