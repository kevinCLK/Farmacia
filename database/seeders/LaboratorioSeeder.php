<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LaboratorioSeeder extends Seeder
{
    public function run(): void
    {
        $laboratorios = [
            'Bayer',
            'Novartis',
            'Pfizer',
            'Johnson & Johnson',
            'Merck',
            'AbbVie',
            'Bristol-Myers Squibb',
            'Amgen',
            'Eli Lilly',
            'Gilead Sciences',
            'Roche',
            'Sanofi',
            'GSK (GlaxoSmithKline)',
            'Astrazeneca',
            'Boehringer Ingelheim',
        ];

        foreach ($laboratorios as $laboratorio) {
            DB::table('laboratorios')->insert([
                'la_nombre' => $laboratorio,
                'la_estado' => 'ACTIVO',
                'la_fecha_reg' => date('Y-m-d'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
