<?php

namespace Database\Factories;

use App\Models\Laboratorio;
use Illuminate\Database\Eloquent\Factories\Factory;

class LaboratorioFactory extends Factory
{
    protected $model = Laboratorio::class;

    public function definition(): array
    {
        return [
            'la_nombre' => $this->faker->unique()->company(),
            'la_estado' => 'ACTIVO',
            'la_fecha_reg' => $this->faker->date('Y-m-d'),
        ];
    }
}
