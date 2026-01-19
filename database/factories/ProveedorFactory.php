<?php

namespace Database\Factories;

use App\Models\Proveedore;
use App\Models\Laboratorio;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProveedorFactory extends Factory
{
    protected $model = Proveedore::class;

    public function definition(): array
    {
        return [
            'prov_nombre' => $this->faker->unique()->company(),
            'prov_contacto' => $this->faker->name(),
            'prov_email' => $this->faker->unique()->companyEmail(),
            'prov_telefono' => $this->faker->phoneNumber(),
            'prov_ciudad' => $this->faker->city(),
            'laboratorio_id' => Laboratorio::factory(),
            'estado' => 'ACTIVO',
        ];
    }

    public function activo(): Factory
    {
        return $this->state(fn (array $attributes) => [
            'estado' => 'ACTIVO',
        ]);
    }

    public function inactivo(): Factory
    {
        return $this->state(fn (array $attributes) => [
            'estado' => 'INACTIVO',
        ]);
    }
}
