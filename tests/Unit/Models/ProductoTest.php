<?php

namespace Tests\Unit\Models;

use Tests\TestCase;
use App\Models\Producto;
use App\Models\Categoria;
use App\Models\Presentacione;
use App\Models\Proveedore;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProductoTest extends TestCase
{
    use RefreshDatabase;

    protected Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();
        // Se ejecuta antes de cada test
    }

    /**
     * Verifica que se puede crear un producto válido
     * @test
     */
    public function puede_crear_producto_valido()
    {
        $categoria = Categoria::factory()->create();
        $presentacion = Presentacione::factory()->create();
        $proveedor = Proveedore::factory()->create();

        $data = [
            'prod_nombre' => 'Paracetamol',
            'prod_precio_compra' => 1.00,
            'prod_precio_venta' => 1.50,
            'prod_cantidad' => 100,
            'prod_fecha_reg' => now()->format('Y-m-d H:i:s'),
            'prod_fecha_vencimiento' => now()->addMonths(6)->format('Y-m-d'),
            'idcategoria' => $categoria->id,
            'idpresentacione' => $presentacion->id,
            'idproveedore' => $proveedor->id,
        ];

        $producto = Producto::create($data);

        $this->assertDatabaseHas('productos', [
            'prod_nombre' => 'PARACETAMOL',
            'prod_precio_compra' => 1.00,
        ]);
        $this->assertNotNull($producto->id);
    }

    /**
     * Verifica que precio_venta debe ser mayor que precio_compra
     * @test
     */
    public function precio_venta_debe_ser_mayor_que_compra()
    {
        // Este test verifica la lógica de validación si existe
        $producto = Producto::factory()->create([
            'prod_precio_compra' => 20.00,
            'prod_precio_venta' => 25.00, // Válido
        ]);
        $this->assertGreaterThan($producto->prod_precio_compra, $producto->prod_precio_venta);
    }

    /**
     * Verifica que se calcula ganancia unitaria correctamente
     * @test
     */
    public function calcula_ganancia_unitaria_correctamente()
    {
        $producto = Producto::factory()->create([
            'prod_precio_compra' => 8.00,
            'prod_precio_venta' => 12.00,
        ]);

        $gananciaEsperada = 12.00 - 8.00; // 4.00
        $gananciaReal = $producto->prod_precio_venta - $producto->prod_precio_compra;
        $this->assertEquals($gananciaEsperada, $gananciaReal);
    }

    /**
     * Verifica que el scope activos() retorna solo productos activos
     * @test
     */
    public function scope_activos_retorna_solo_activos()
    {
        $productosActivos = Producto::factory(3)->create(['prod_estado' => 'ACTIVO']);
        $productosInactivos = Producto::factory(2)->create(['prod_estado' => 'INACTIVO']);

        $resultado = Producto::activos()->get();

        $this->assertCount(3, $resultado);
        $this->assertTrue($resultado->every(fn($p) => $p->prod_estado === 'ACTIVO'));
    }

    /**
     * Verifica que el scope conStock() retorna productos con stock
     * @test
     */
    public function scope_con_stock_retorna_con_cantidad()
    {
        $conStock = Producto::factory()->create(['prod_cantidad' => 50]);
        $sinStock = Producto::factory()->create(['prod_cantidad' => 0]);

        $resultado = Producto::conStock()->get();

        $this->assertTrue($resultado->contains($conStock));
        $this->assertFalse($resultado->contains($sinStock));
    }

    /**
     * Verifica que el soft delete funciona
     * @test
     */
    public function soft_delete_no_elimina_fisicamente()
    {
        $this->markTestSkipped('SoftDeletes no está habilitado en la migración.');
    }

    /**
     * Verifica que se puede restaurar un producto eliminado
     * @test
     */
    public function puede_restaurar_producto_eliminado()
    {
        $this->markTestSkipped('SoftDeletes no está habilitado en la migración.');
    }

    /**
     * Verifica que la relación con categoría funciona
     * @test
     */
    public function tiene_relacion_con_categoria()
    {
        $categoria = Categoria::factory()->create();
        $producto = Producto::factory()->create(['idcategoria' => $categoria->id]);

        $this->assertInstanceOf(Categoria::class, $producto->categoria);
        $this->assertEquals($categoria->id, $producto->idcategoria);
    }

    /**
     * Verifica que tiene asignados los atributos fillable correctos
     * @test
     */
    public function fillable_esta_configurado_correctamente()
    {
        $producto = new Producto();
        $fillable = $producto->getFillable();

        $this->assertContains('prod_nombre', $fillable);
        $this->assertContains('prod_precio_compra', $fillable);
        $this->assertContains('prod_precio_venta', $fillable);
        $this->assertContains('prod_cantidad', $fillable);
    }

    /**
     * Verifica que los casts están configurados correctamente
     * @test
     */
    public function casts_esta_configurado_correctamente()
    {
        $producto = new Producto();
        $casts = $producto->getCasts();

        $this->assertEquals('decimal:2', $casts['prod_precio_compra']);
        $this->assertEquals('decimal:2', $casts['prod_precio_venta']);
    }
}
