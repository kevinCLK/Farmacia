<?php

namespace Tests\Feature\Controllers;

use Tests\TestCase;
use App\Models\User;
use App\Models\Producto;
use App\Models\Categoria;
use App\Models\Presentacione;
use App\Models\Proveedore;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProductoControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Categoria $categoria;
    protected Presentacione $presentacion;
    protected Proveedore $proveedor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->categoria = Categoria::factory()->create();
        $this->presentacion = Presentacione::factory()->create();
        $this->proveedor = Proveedore::factory()->create();
    }

    /**
     * Verifica que lista de productos requiere autenticación
     * @test
     */
    public function lista_productos_requiere_autenticacion()
    {
        $response = $this->getJson('/api/productos');

        $response->assertUnauthorized();
    }

    /**
     * Verifica que usuario autenticado puede listar productos
     * @test
     */
    public function usuario_autenticado_puede_listar_productos()
    {
        Producto::factory(5)->create(['estado' => 'ACTIVO']);

        $response = $this->actingAs($this->user)
                         ->getJson('/api/productos');

        $response->assertOk()
                 ->assertJsonStructure(['success', 'data' => ['*' => ['id', 'nombre']]]);
    }

    /**
     * Verifica que se puede crear producto con validación
     * @test
     */
    public function puede_crear_producto_con_validacion()
    {
        $response = $this->actingAs($this->user)
                         ->postJson('/api/productos', [
                             'nombre' => 'Paracetamol 500mg',
                             'precio_compra' => 10.00,
                             'precio_venta' => 15.00,
                             'cantidad' => 100,
                             'lote' => 'LOTE001',
                             'fecha_vencimiento' => now()->addMonths(6)->format('Y-m-d'),
                             'categoria_id' => $this->categoria->id,
                             'presentacion_id' => $this->presentacion->id,
                             'proveedor_id' => $this->proveedor->id,
                         ]);

        $response->assertCreated()
                 ->assertJsonStructure(['success', 'data' => ['id', 'nombre']]);

        $this->assertDatabaseHas('productos', [
            'nombre' => 'Paracetamol 500mg',
        ]);
    }

    /**
     * Verifica que crear producto sin datos requeridos falla
     * @test
     */
    public function crear_producto_sin_datos_requeridos_falla()
    {
        $response = $this->actingAs($this->user)
                         ->postJson('/api/productos', [
                             'nombre' => 'Producto Incompleto',
                             // Faltan precio_compra, precio_venta, etc
                         ]);

        $response->assertUnprocessable()
                 ->assertJsonValidationErrors(['precio_compra', 'precio_venta', 'cantidad']);
    }

    /**
     * Verifica que precio_venta debe ser mayor que precio_compra
     * @test
     */
    public function precio_venta_debe_ser_mayor_que_compra()
    {
        $response = $this->actingAs($this->user)
                         ->postJson('/api/productos', [
                             'nombre' => 'Producto Inválido',
                             'precio_compra' => 20.00,
                             'precio_venta' => 10.00, // Inválido
                             'cantidad' => 100,
                             'lote' => 'LOTE001',
                             'categoria_id' => $this->categoria->id,
                             'presentacion_id' => $this->presentacion->id,
                             'proveedor_id' => $this->proveedor->id,
                         ]);

        $response->assertUnprocessable()
                 ->assertJsonValidationErrors('precio_venta');
    }

    /**
     * Verifica que se puede actualizar producto
     * @test
     */
    public function puede_actualizar_producto()
    {
        $producto = Producto::factory()->create();

        $response = $this->actingAs($this->user)
                         ->putJson("/api/productos/{$producto->id}", [
                             'nombre' => 'Nombre Actualizado',
                             'precio_venta' => 20.00,
                             'cantidad' => 50,
                         ]);

        $response->assertOk();
        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'nombre' => 'Nombre Actualizado',
        ]);
    }

    /**
     * Verifica que se puede obtener producto por ID
     * @test
     */
    public function puede_obtener_producto_por_id()
    {
        $producto = Producto::factory()->create();

        $response = $this->actingAs($this->user)
                         ->getJson("/api/productos/{$producto->id}");

        $response->assertOk()
                 ->assertJsonPath('data.id', $producto->id)
                 ->assertJsonPath('data.nombre', $producto->nombre);
    }

    /**
     * Verifica que obtener producto inexistente retorna error
     * @test
     */
    public function obtener_producto_inexistente_retorna_error()
    {
        $response = $this->actingAs($this->user)
                         ->getJson('/api/productos/99999');

        $response->assertNotFound();
    }

    /**
     * Verifica que se puede obtener resumen financiero
     * @test
     */
    public function puede_obtener_resumen_financiero()
    {
        $producto = Producto::factory()->create([
            'cantidad' => 100,
            'precio_compra' => 10.00,
            'precio_venta' => 15.00,
        ]);

        $response = $this->actingAs($this->user)
                         ->getJson("/api/productos/{$producto->id}/resumen-financiero");

        $response->assertOk()
                 ->assertJsonStructure([
                     'data' => ['ganancia_unitaria', 'valor_inventario', 'ingresos_potenciales']
                 ]);
    }

    /**
     * Verifica que se pueden obtener productos con bajo stock
     * @test
     */
    public function puede_obtener_productos_bajo_stock()
    {
        Producto::factory()->create(['cantidad' => 5]); // Bajo stock
        Producto::factory()->create(['cantidad' => 100]); // Stock normal

        $response = $this->actingAs($this->user)
                         ->getJson('/api/productos/alertas/bajo-stock?minimo=10');

        $response->assertOk();
        // Debería retornar el producto con bajo stock
    }

    /**
     * Verifica que se pueden obtener productos próximos a vencer
     * @test
     */
    public function puede_obtener_productos_proximos_vencer()
    {
        Producto::factory()->create(['fecha_vencimiento' => now()->addDays(5)]); // Próximo
        Producto::factory()->create(['fecha_vencimiento' => now()->addMonths(6)]); // Normal

        $response = $this->actingAs($this->user)
                         ->getJson('/api/productos/alertas/proximo-vencimiento?dias=10');

        $response->assertOk();
        // Debería retornar el producto próximo a vencer
    }

    /**
     * Verifica que se puede cambiar estado de producto
     * @test
     */
    public function puede_cambiar_estado_producto()
    {
        $producto = Producto::factory()->create(['estado' => 'ACTIVO']);

        $response = $this->actingAs($this->user)
                         ->patchJson("/api/productos/{$producto->id}/estado", [
                             'estado' => 'INACTIVO',
                         ]);

        $response->assertOk();
        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'estado' => 'INACTIVO',
        ]);
    }

    /**
     * Verifica que se puede eliminar (soft delete) producto
     * @test
     */
    public function puede_eliminar_producto()
    {
        $producto = Producto::factory()->create();

        $response = $this->actingAs($this->user)
                         ->deleteJson("/api/productos/{$producto->id}");

        $response->assertOk();
        $this->assertSoftDeleted('productos', ['id' => $producto->id]);
    }
}
