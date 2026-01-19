<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProveedorSeeder extends Seeder
{
    public function run(): void
    {
        $proveedores = [
            [
                'nombre' => 'Distribuidora Farmacéutica del Oriente',
                'email' => 'ventas@dfdo.com',
                'telefono' => '591-2-2222222',
                'direccion' => 'Calle Potosí 123, Santa Cruz',
                'lab_id' => 1,
            ],
            [
                'nombre' => 'Pharmalab Bolivia',
                'email' => 'info@pharmalab.com',
                'telefono' => '591-2-3333333',
                'direccion' => 'Avenida Mariscal Santa Cruz 456, La Paz',
                'lab_id' => 2,
            ],
            [
                'nombre' => 'Medicamentos Andinos',
                'email' => 'contacto@medandinos.com',
                'telefono' => '591-4-4444444',
                'direccion' => 'Calle Cochabamba 789, Cochabamba',
                'lab_id' => 3,
            ],
            [
                'nombre' => 'Distribuciones FarmaCorp',
                'email' => 'ventas@farmacorp.com',
                'telefono' => '591-2-5555555',
                'direccion' => 'Avenida 6 de Agosto 321, La Paz',
                'lab_id' => 4,
            ],
            [
                'nombre' => 'Farmalogística Bolivia',
                'email' => 'logistica@farmalog.com',
                'telefono' => '591-2-6666666',
                'direccion' => 'Calle Montes 654, La Paz',
                'lab_id' => 5,
            ],
            [
                'nombre' => 'Grupo Farmacéutico Nacional',
                'email' => 'info@gfn.com',
                'telefono' => '591-3-7777777',
                'direccion' => 'Avenida Brasil 987, Santa Cruz',
                'lab_id' => 6,
            ],
            [
                'nombre' => 'ProMedicinas',
                'email' => 'contacto@promedicinas.com',
                'telefono' => '591-2-8888888',
                'direccion' => 'Calle Genaro Sanjinés 111, La Paz',
                'lab_id' => 7,
            ],
            [
                'nombre' => 'Farmadistribución Pacífica',
                'email' => 'ventas@farmapacifico.com',
                'telefono' => '591-4-9999999',
                'direccion' => 'Avenida Heroínas 222, Cochabamba',
                'lab_id' => 8,
            ],
        ];

        foreach ($proveedores as $proveedor) {
            DB::table('proveedores')->insert([
                'pro_nombre' => $proveedor['nombre'],
                'pro_email' => $proveedor['email'],
                'pro_telefono' => $proveedor['telefono'],
                'pro_direccion' => $proveedor['direccion'],
                'pro_estado' => 'ACTIVO',
                'laboratorios_id' => $proveedor['lab_id'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
