<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductoSeeder extends Seeder
{
    public function run(): void
    {
        $productos = [
            [
                'nombre' => 'Paracetamol 500mg',
                'cantidad' => 100,
                'precio_compra' => 0.50,
                'precio_venta' => 1.00,
                'categoria_id' => 1,
                'presentacion_id' => 1,
                'proveedor_id' => 1,
                'vencimiento' => date('Y-m-d', strtotime('+1 year')),
            ],
            [
                'nombre' => 'Ibuprofeno 400mg',
                'cantidad' => 80,
                'precio_compra' => 0.75,
                'precio_venta' => 1.50,
                'categoria_id' => 3,
                'presentacion_id' => 1,
                'proveedor_id' => 2,
                'vencimiento' => date('Y-m-d', strtotime('+1 year')),
            ],
            [
                'nombre' => 'Amoxicilina 500mg',
                'cantidad' => 50,
                'precio_compra' => 1.20,
                'precio_venta' => 2.50,
                'categoria_id' => 2,
                'presentacion_id' => 2,
                'proveedor_id' => 3,
                'vencimiento' => date('Y-m-d', strtotime('+1 year')),
            ],
            [
                'nombre' => 'Loratadina 10mg',
                'cantidad' => 60,
                'precio_compra' => 0.40,
                'precio_venta' => 0.80,
                'categoria_id' => 4,
                'presentacion_id' => 1,
                'proveedor_id' => 4,
                'vencimiento' => date('Y-m-d', strtotime('+1 year')),
            ],
            [
                'nombre' => 'Vitamina C 500mg',
                'cantidad' => 150,
                'precio_compra' => 0.30,
                'precio_venta' => 0.60,
                'categoria_id' => 5,
                'presentacion_id' => 2,
                'proveedor_id' => 5,
                'vencimiento' => date('Y-m-d', strtotime('+1 year')),
            ],
            [
                'nombre' => 'Loperamida 2mg',
                'cantidad' => 40,
                'precio_compra' => 0.35,
                'precio_venta' => 0.70,
                'categoria_id' => 6,
                'presentacion_id' => 1,
                'proveedor_id' => 6,
                'vencimiento' => date('Y-m-d', strtotime('+1 year')),
            ],
            [
                'nombre' => 'Pseudoefedrina 30mg',
                'cantidad' => 70,
                'precio_compra' => 0.45,
                'precio_venta' => 0.90,
                'categoria_id' => 7,
                'presentacion_id' => 7,
                'proveedor_id' => 7,
                'vencimiento' => date('Y-m-d', strtotime('+6 months')),
            ],
            [
                'nombre' => 'Fluconazol 150mg',
                'cantidad' => 30,
                'precio_compra' => 1.50,
                'precio_venta' => 3.00,
                'categoria_id' => 8,
                'presentacion_id' => 2,
                'proveedor_id' => 8,
                'vencimiento' => date('Y-m-d', strtotime('+1 year')),
            ],
            [
                'nombre' => 'Omeprazol 20mg',
                'cantidad' => 90,
                'precio_compra' => 0.60,
                'precio_venta' => 1.20,
                'categoria_id' => 9,
                'presentacion_id' => 2,
                'proveedor_id' => 1,
                'vencimiento' => date('Y-m-d', strtotime('+1 year')),
            ],
            [
                'nombre' => 'Ketoconazol Crema 2%',
                'cantidad' => 25,
                'precio_compra' => 2.00,
                'precio_venta' => 4.00,
                'categoria_id' => 10,
                'presentacion_id' => 8,
                'proveedor_id' => 2,
                'vencimiento' => date('Y-m-d', strtotime('+1 year')),
            ],
            [
                'nombre' => 'Suero Fisiológico 0.9%',
                'cantidad' => 120,
                'precio_compra' => 0.25,
                'precio_venta' => 0.50,
                'categoria_id' => 1,
                'presentacion_id' => 5,
                'proveedor_id' => 3,
                'vencimiento' => date('Y-m-d', strtotime('+6 months')),
            ],
            [
                'nombre' => 'Diclofenaco 50mg',
                'cantidad' => 45,
                'precio_compra' => 0.55,
                'precio_venta' => 1.10,
                'categoria_id' => 3,
                'presentacion_id' => 1,
                'proveedor_id' => 4,
                'vencimiento' => date('Y-m-d', strtotime('+1 year')),
            ],
            [
                'nombre' => 'Cetirizina 10mg',
                'cantidad' => 55,
                'precio_compra' => 0.38,
                'precio_venta' => 0.75,
                'categoria_id' => 4,
                'presentacion_id' => 1,
                'proveedor_id' => 5,
                'vencimiento' => date('Y-m-d', strtotime('+1 year')),
            ],
            [
                'nombre' => 'Ácido Acetilsalicílico 100mg',
                'cantidad' => 200,
                'precio_compra' => 0.10,
                'precio_venta' => 0.20,
                'categoria_id' => 1,
                'presentacion_id' => 3,
                'proveedor_id' => 6,
                'vencimiento' => date('Y-m-d', strtotime('+2 years')),
            ],
        ];

        foreach ($productos as $producto) {
            DB::table('productos')->insert([
                'prod_nombre' => $producto['nombre'],
                'prod_cantidad' => $producto['cantidad'],
                'prod_precio_compra' => $producto['precio_compra'],
                'prod_precio_venta' => $producto['precio_venta'],
                'prod_estado' => 'ACTIVO',
                'prod_fecha_reg' => date('Y-m-d'),
                'prod_fecha_vencimiento' => $producto['vencimiento'],
                'idcategoria' => $producto['categoria_id'],
                'idpresentacione' => $producto['presentacion_id'],
                'idproveedore' => $producto['proveedor_id'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
