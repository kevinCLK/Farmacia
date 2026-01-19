<?php

namespace Database\Factories;

use App\Models\Presentacione;
use Illuminate\Database\Eloquent\Factories\Factory;

class PresentacioneFactory extends Factory
{
    protected $model = Presentacione::class;

    public function definition(): array
    {
        return [
            'pre_nombre' => $this->faker->unique()->word(),
            'pre_estado' => 'ACTIVO',
            'pre_fecha_reg' => $this->faker->date('Y-m-d'),
        ];
    }
}
