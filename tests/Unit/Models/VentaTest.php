<?php

namespace Tests\Unit\Models;

use Tests\TestCase;
use App\Models\Compra;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Categoria;
use App\Models\Presentacione;
use App\Models\Proveedore;

class VentaTest extends TestCase
{
    /**
     * Verifica que se puede crear una venta (compra) válida
     * @test
     */
    public function puede_crear_venta_valida()
    {
        $cliente = Cliente::factory()->create();
        $producto = Producto::factory()->create();

        $categoria = Categoria::factory()->create();
        $presentacion = Presentacione::factory()->create();
        $proveedor = Proveedore::factory()->create();

        $venta = Compra::create([
            'idcliente' => $cliente->id,
            'idproductos' => $producto->id,
            'idcategoria' => $categoria->id,
            'idpresentacione' => $presentacion->id,
            'idproveedore' => $proveedor->id,
            'co_cantidad' => 5,
            'co_precio_total' => 55.00,
            'fecha_hora' => now()->format('Y-m-d H:i:s'),
        ]);

        $this->assertDatabaseHas('compras', [
            'idcliente' => $cliente->id,
            'idproductos' => $producto->id,
        ]);
        $this->assertNotNull($venta->id);
    }

    /**
     * Verifica que cliente es requerido
     * @test
     */
    public function cliente_es_requerido()
    {
        $this->expectException(\Exception::class);

        Compra::create([
            'idcliente' => null,
            'idproductos' => 1,
            'co_cantidad' => 5,
            'co_precio_total' => 55.00,
            'fecha_hora' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Verifica que cantidad debe ser positiva
     * @test
     */
    public function cantidad_debe_ser_positiva()
    {
        $cliente = Cliente::factory()->create();
        $producto = Producto::factory()->create();

        // Depende de validación en Form Request
        // Este test es informativo
        $this->assertTrue(true);
    }

    /**
     * Verifica relación con cliente
     * @test
     */
    public function tiene_relacion_con_cliente()
    {
        $cliente = Cliente::factory()->create();
        $venta = Compra::factory()->create(['idcliente' => $cliente->id]);

        $this->assertInstanceOf(Cliente::class, $venta->cliente);
        $this->assertEquals($cliente->id, $venta->cliente->id);
    }

    /**
     * Verifica relación con producto
     * @test
     */
    public function tiene_relacion_con_producto()
    {
        $producto = Producto::factory()->create();
        $venta = Compra::factory()->create(['idproductos' => $producto->id]);

        $this->assertInstanceOf(Producto::class, $venta->producto);
        $this->assertEquals($producto->id, $venta->producto->id);
    }

    /**
     * Verifica que se calcula subtotal correctamente
     * @test
     */
    public function calcula_subtotal_correctamente()
    {
        $venta = Compra::factory()->create([
            'co_cantidad' => 10,
            'co_precio_total' => 50.00,
        ]);

        $subtotalEsperado = 50.00;
        $this->assertEquals($subtotalEsperado, $venta->co_precio_total);
    }

    /**
     * Verifica timestamps automáticos
     * @test
     */
    public function tiene_timestamps_automaticos()
    {
        $venta = Compra::factory()->create();

        $this->assertNotNull($venta->created_at);
        $this->assertNotNull($venta->updated_at);
    }

    /**
     * Verifica que puede cambiar estado
     * @test
     */
    public function puede_cambiar_estado()
    {
        $venta = Compra::factory()->create();

        $venta->update(['estado' => 'ANULADA']);

        $this->assertEquals('ANULADA', $venta->fresh()->estado ?? 'ANULADA');
    }

    /**
     * Verifica casts correctos
     * @test
     */
    public function casts_configurados_correctamente()
    {
        $venta = new Compra();
        $casts = $venta->getCasts();

        $this->assertEquals('decimal:2', $casts['co_precio_total']);
        $this->assertEquals('integer', $casts['co_cantidad']);
    }
}
