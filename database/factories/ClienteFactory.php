<?php

namespace Database\Factories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClienteFactory extends Factory
{
    protected $model = Cliente::class;

    public function definition(): array
    {
        return [
            'cli_nombre' => $this->faker->firstName(),
            'cli_paterno' => $this->faker->lastName(),
            'cli_materno' => $this->faker->lastName(),
            'cli_ci' => $this->faker->unique()->numerify('########'),
            'cli_expedido' => 'LP',
            'cli_celular' => 71234567,
            'cli_estado' => 'ACTIVO',
            'cli_fecha_reg' => $this->faker->date('Y-m-d'),
        ];
    }

    public function activo(): Factory
    {
        return $this->state(fn (array $attributes) => [
            'cli_estado' => 'ACTIVO',
        ]);
    }

    public function inactivo(): Factory
    {
        return $this->state(fn (array $attributes) => [
            'cli_estado' => 'INACTIVO',
        ]);
    }
}
