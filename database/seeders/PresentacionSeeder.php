<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PresentacionSeeder extends Seeder
{
    public function run(): void
    {
        $presentaciones = [
            'Tabletas',
            'Cápsulas',
            'Grajeas',
            'Polvo',
            'Solución Inyectable',
            'Suspensión',
            'Jarabe',
            'Crema',
            'Pomada',
            'Gotas',
            'Aerosol',
            'Gel',
        ];

        foreach ($presentaciones as $presentacion) {
            DB::table('presentaciones')->insert([
                'pre_nombre' => $presentacion,
                'pre_estado' => 'ACTIVO',
                'pre_fecha_reg' => date('Y-m-d'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
