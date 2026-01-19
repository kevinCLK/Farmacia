<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            'Analgésicos',
            'Antibióticos',
            'Antiinflamatorios',
            'Antialérgicos',
            'Vitaminas',
            'Antidiarreicos',
            'Descongestionantes',
            'Antifungicos',
            'Antiácidos',
            'Antimicóticos',
        ];

        foreach ($categorias as $categoria) {
            DB::table('categorias')->insert([
                'ca_nombre' => $categoria,
                'ca_estado' => 'ACTIVO',
                'ca_fecha_reg' => date('Y-m-d'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
