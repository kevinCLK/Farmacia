<?php

namespace Database\Factories;

use App\Models\Proveedore;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProveedoreFactory extends Factory
{
    protected $model = Proveedore::class;

    public function definition(): array
    {
        return [
            'pro_nombre' => $this->faker->company(),
            'pro_email' => $this->faker->unique()->companyEmail(),
            'pro_telefono' => $this->faker->numerify('##########'),
            'pro_direccion' => $this->faker->address(),
            'pro_estado' => 'ACTIVO',
            'laboratorios_id' => \App\Models\Laboratorio::factory(),
        ];
    }
}
