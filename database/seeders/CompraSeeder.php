<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CompraSeeder extends Seeder
{
    public function run(): void
    {
        $compras = [
            [
                'cantidad' => 2,
                'precio_total' => 2.00,
                'cliente_id' => 1,
                'producto_id' => 1,
                'categoria_id' => 1,
                'presentacion_id' => 1,
                'proveedor_id' => 1,
            ],
            [
                'cantidad' => 1,
                'precio_total' => 1.50,
                'cliente_id' => 2,
                'producto_id' => 2,
                'categoria_id' => 3,
                'presentacion_id' => 1,
                'proveedor_id' => 2,
            ],
            [
                'cantidad' => 3,
                'precio_total' => 7.50,
                'cliente_id' => 3,
                'producto_id' => 3,
                'categoria_id' => 2,
                'presentacion_id' => 2,
                'proveedor_id' => 3,
            ],
            [
                'cantidad' => 2,
                'precio_total' => 1.60,
                'cliente_id' => 4,
                'producto_id' => 4,
                'categoria_id' => 4,
                'presentacion_id' => 1,
                'proveedor_id' => 4,
            ],
            [
                'cantidad' => 5,
                'precio_total' => 3.00,
                'cliente_id' => 5,
                'producto_id' => 5,
                'categoria_id' => 5,
                'presentacion_id' => 2,
                'proveedor_id' => 5,
            ],
            [
                'cantidad' => 1,
                'precio_total' => 0.70,
                'cliente_id' => 6,
                'producto_id' => 6,
                'categoria_id' => 6,
                'presentacion_id' => 1,
                'proveedor_id' => 6,
            ],
            [
                'cantidad' => 2,
                'precio_total' => 1.80,
                'cliente_id' => 7,
                'producto_id' => 7,
                'categoria_id' => 7,
                'presentacion_id' => 7,
                'proveedor_id' => 7,
            ],
            [
                'cantidad' => 1,
                'precio_total' => 3.00,
                'cliente_id' => 8,
                'producto_id' => 8,
                'categoria_id' => 8,
                'presentacion_id' => 2,
                'proveedor_id' => 8,
            ],
            [
                'cantidad' => 3,
                'precio_total' => 3.60,
                'cliente_id' => 9,
                'producto_id' => 9,
                'categoria_id' => 9,
                'presentacion_id' => 2,
                'proveedor_id' => 1,
            ],
            [
                'cantidad' => 1,
                'precio_total' => 4.00,
                'cliente_id' => 10,
                'producto_id' => 10,
                'categoria_id' => 10,
                'presentacion_id' => 8,
                'proveedor_id' => 2,
            ],
            [
                'cantidad' => 2,
                'precio_total' => 1.00,
                'cliente_id' => 1,
                'producto_id' => 11,
                'categoria_id' => 1,
                'presentacion_id' => 5,
                'proveedor_id' => 3,
            ],
            [
                'cantidad' => 1,
                'precio_total' => 1.10,
                'cliente_id' => 2,
                'producto_id' => 12,
                'categoria_id' => 3,
                'presentacion_id' => 1,
                'proveedor_id' => 4,
            ],
            [
                'cantidad' => 2,
                'precio_total' => 1.50,
                'cliente_id' => 3,
                'producto_id' => 13,
                'categoria_id' => 4,
                'presentacion_id' => 1,
                'proveedor_id' => 5,
            ],
            [
                'cantidad' => 4,
                'precio_total' => 0.80,
                'cliente_id' => 4,
                'producto_id' => 14,
                'categoria_id' => 1,
                'presentacion_id' => 3,
                'proveedor_id' => 6,
            ],
            [
                'cantidad' => 1,
                'precio_total' => 2.50,
                'cliente_id' => 5,
                'producto_id' => 2,
                'categoria_id' => 3,
                'presentacion_id' => 1,
                'proveedor_id' => 2,
            ],
        ];

        foreach ($compras as $compra) {
            DB::table('compras')->insert([
                'co_cantidad' => $compra['cantidad'],
                'co_precio_total' => $compra['precio_total'],
                'fecha_hora' => now(),
                'idcliente' => $compra['cliente_id'],
                'idproductos' => $compra['producto_id'],
                'idcategoria' => $compra['categoria_id'],
                'idpresentacione' => $compra['presentacion_id'],
                'idproveedore' => $compra['proveedor_id'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
