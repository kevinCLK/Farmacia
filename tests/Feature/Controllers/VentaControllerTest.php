<?php

namespace Tests\Feature\Controllers;

use Tests\TestCase;
use App\Models\User;
use App\Models\Compra;
use App\Models\Cliente;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;

class VentaControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Cliente $cliente;
    protected Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->cliente = Cliente::factory()->create();
        $this->producto = Producto::factory()->create(['cantidad' => 100]);
    }

    /**
     * Verifica que crear venta requiere autenticación
     * @test
     */
    public function crear_venta_requiere_autenticacion()
    {
        $response = $this->postJson('/api/compras', [
            'cliente_id' => $this->cliente->id,
            'producto_id' => $this->producto->id,
            'cantidad' => 5,
        ]);

        $response->assertUnauthorized();
    }

    /**
     * Verifica que se puede crear venta con datos válidos
     * @test
     */
    public function puede_crear_venta_con_datos_validos()
    {
        $response = $this->actingAs($this->user)
                         ->postJson('/api/compras', [
                             'cliente_id' => $this->cliente->id,
                             'producto_id' => $this->producto->id,
                             'cantidad' => 5,
                         ]);

        $response->assertCreated()
                 ->assertJsonStructure(['success', 'data' => ['id', 'cliente_id', 'producto_id']]);

        $this->assertDatabaseHas('compras', [
            'cliente_id' => $this->cliente->id,
            'producto_id' => $this->producto->id,
            'cantidad' => 5,
        ]);
    }

    /**
     * Verifica que venta falla si no hay stock suficiente
     * @test
     */
    public function crear_venta_falla_sin_stock_suficiente()
    {
        $productoSinStock = Producto::factory()->create(['cantidad' => 2]);

        $response = $this->actingAs($this->user)
                         ->postJson('/api/compras', [
                             'cliente_id' => $this->cliente->id,
                             'producto_id' => $productoSinStock->id,
                             'cantidad' => 5, // Más de lo disponible
                         ]);

        $response->assertUnprocessable()
                 ->assertJsonValidationErrors('cantidad');
    }

    /**
     * Verifica que stock se descuenta después de venta
     * @test
     */
    public function stock_se_descuenta_despues_de_venta()
    {
        $cantidadInicial = $this->producto->cantidad;
        $cantidadVenta = 5;

        $this->actingAs($this->user)
             ->postJson('/api/compras', [
                 'cliente_id' => $this->cliente->id,
                 'producto_id' => $this->producto->id,
                 'cantidad' => $cantidadVenta,
             ]);

        $this->producto->refresh();
        $this->assertEquals($cantidadInicial - $cantidadVenta, $this->producto->cantidad);
    }

    /**
     * Verifica que se puede listar ventas
     * @test
     */
    public function puede_listar_ventas()
    {
        Compra::factory(3)->create();

        $response = $this->actingAs($this->user)
                         ->getJson('/api/compras');

        $response->assertOk()
                 ->assertJsonStructure(['success', 'data' => ['*' => ['id', 'cliente_id']]]);
    }

    /**
     * Verifica que se puede buscar producto para venta
     * @test
     */
    public function puede_buscar_producto()
    {
        $response = $this->actingAs($this->user)
                         ->getJson("/api/productos/buscar?id={$this->producto->id}");

        $response->assertOk()
                 ->assertJsonPath('data.id', $this->producto->id);
    }

    /**
     * Verifica que se puede buscar cliente por carnet
     * @test
     */
    public function puede_buscar_cliente_por_carnet()
    {
        $response = $this->actingAs($this->user)
                         ->getJson("/api/clientes/buscar-ci?ci={$this->cliente->ci}");

        $response->assertOk()
                 ->assertJsonPath('data.id', $this->cliente->id);
    }

    /**
     * Verifica que se puede obtener reporte de ventas
     * @test
     */
    public function puede_obtener_reporte_ventas()
    {
        Compra::factory(5)->create();

        $response = $this->actingAs($this->user)
                         ->getJson('/api/compras/reportes/ventas');

        $response->assertOk()
                 ->assertJsonStructure(['success', 'data' => ['total', 'promedio']]);
    }

    /**
     * Verifica que se puede anular venta
     * @test
     */
    public function puede_anular_venta()
    {
        $venta = Compra::factory()->create([
            'producto_id' => $this->producto->id,
            'cantidad' => 5,
            'estado' => 'COMPLETADA',
        ]);

        // Disminuir stock por la venta
        $this->producto->decrement('cantidad', 5);

        $response = $this->actingAs($this->user)
                         ->patchJson("/api/compras/{$venta->id}/anular");

        $response->assertOk();
        $this->assertDatabaseHas('compras', [
            'id' => $venta->id,
            'estado' => 'ANULADA',
        ]);
    }

    /**
     * Verifica que se restaura stock al anular venta
     * @test
     */
    public function se_restaura_stock_al_anular()
    {
        $cantidadInicial = $this->producto->cantidad;
        
        $venta = Compra::factory()->create([
            'producto_id' => $this->producto->id,
            'cantidad' => 5,
        ]);

        $this->producto->decrement('cantidad', 5);

        $this->actingAs($this->user)
             ->patchJson("/api/compras/{$venta->id}/anular");

        $this->producto->refresh();
        $this->assertEquals($cantidadInicial, $this->producto->cantidad);
    }
}
