<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClienteSeeder extends Seeder
{
    public function run(): void
    {
        $clientes = [
            [
                'ci' => '1234567',
                'expedido' => 'LP',
                'nombre' => 'Juan',
                'paterno' => 'García',
                'materno' => 'López',
                'celular' => 71123456,
            ],
            [
                'ci' => '2345678',
                'expedido' => 'SC',
                'nombre' => 'María',
                'paterno' => 'Rodríguez',
                'materno' => 'Martínez',
                'celular' => 72234567,
            ],
            [
                'ci' => '3456789',
                'expedido' => 'CBB',
                'nombre' => 'Carlos',
                'paterno' => 'Fernández',
                'materno' => 'González',
                'celular' => 73345678,
            ],
            [
                'ci' => '4567890',
                'expedido' => 'LP',
                'nombre' => 'Ana',
                'paterno' => 'Pérez',
                'materno' => 'Ramírez',
                'celular' => 74456789,
            ],
            [
                'ci' => '5678901',
                'expedido' => 'SC',
                'nombre' => 'Pedro',
                'paterno' => 'López',
                'materno' => 'Díaz',
                'celular' => 75567890,
            ],
            [
                'ci' => '6789012',
                'expedido' => 'CBB',
                'nombre' => 'Laura',
                'paterno' => 'Sánchez',
                'materno' => 'Flores',
                'celular' => 76678901,
            ],
            [
                'ci' => '7890123',
                'expedido' => 'LP',
                'nombre' => 'Roberto',
                'paterno' => 'Quispe',
                'materno' => 'Mamani',
                'celular' => 77789012,
            ],
            [
                'ci' => '8901234',
                'expedido' => 'SC',
                'nombre' => 'Claudia',
                'paterno' => 'Vargas',
                'materno' => 'Vázquez',
                'celular' => 78890123,
            ],
            [
                'ci' => '9012345',
                'expedido' => 'CBB',
                'nombre' => 'Miguel',
                'paterno' => 'Zambrano',
                'materno' => 'Medina',
                'celular' => 79901234,
            ],
            [
                'ci' => '1023456',
                'expedido' => 'LP',
                'nombre' => 'Sandra',
                'paterno' => 'Salazar',
                'materno' => 'Ruiz',
                'celular' => 70012345,
            ],
        ];

        foreach ($clientes as $cliente) {
            DB::table('clientes')->insert([
                'cli_ci' => $cliente['ci'],
                'cli_expedido' => $cliente['expedido'],
                'cli_nombre' => $cliente['nombre'],
                'cli_paterno' => $cliente['paterno'],
                'cli_materno' => $cliente['materno'],
                'cli_celular' => $cliente['celular'],
                'cli_estado' => 'ACTIVO',
                'cli_fecha_reg' => date('Y-m-d'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
