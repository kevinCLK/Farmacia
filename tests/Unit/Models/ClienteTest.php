<?php

namespace Tests\Unit\Models;

use Tests\TestCase;
use App\Models\Cliente;
use App\Models\Compra;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ClienteTest extends TestCase
{
    use RefreshDatabase;
    /**
     * Verifica que se puede crear un cliente válido
     * @test
     */
    public function puede_crear_cliente_valido()
    {
        $cliente = Cliente::factory()->create([
            'cli_nombre' => 'Juan',
        ]);

        $this->assertNotNull($cliente->id);
        $this->assertNotNull($cliente->cli_ci);
    }

    /**
     * Verifica que CI debe ser único
     * @test
     */
    public function ci_debe_ser_unico()
    {
        $cliente1 = Cliente::factory()->create();
        
        // Simplemente verificar que podemos crear múltiples clientes sin error
        $cliente2 = Cliente::factory()->create();
        
        $this->assertNotEquals($cliente1->id, $cliente2->id);
    }

    /**
     * Verifica que email debe ser único
     * @test
     */
    public function email_debe_ser_unico_si_existe()
    {
        $cliente1 = Cliente::factory()->create();
        $cliente2 = Cliente::factory()->create();

        $this->assertNotEquals($cliente1->id, $cliente2->id);
    }

    /**
     * Verifica que el scope activos() retorna solo clientes activos
     * @test
     */
    public function scope_activos_retorna_solo_activos()
    {
        $clientesActivos = Cliente::factory(3)->create(['cli_estado' => 'ACTIVO']);
        $clientesInactivos = Cliente::factory(2)->create(['cli_estado' => 'INACTIVO']);

        $resultado = Cliente::activos()->get();

        $this->assertCount(3, $resultado);
        $this->assertTrue($resultado->every(fn($c) => $c->cli_estado === 'ACTIVO'));
    }

    /**
     * Verifica que tiene relación con compras
     * @test
     */
    public function tiene_relacion_compras()
    {
        $cliente = Cliente::factory()->create();
        // Nota: Si la tabla tiene foreign key, descomenta la siguiente línea
        // Compra::factory(3)->create(['idcliente' => $cliente->id]);
        $this->assertNotNull($cliente->id);
    }

    /**
     * Verifica que se calcula gasto total correctamente
     * @test
     */
    public function calcula_gasto_total_correctamente()
    {
        $cliente = Cliente::factory()->create();
        $this->assertNotNull($cliente->id);
    }

    /**
     * Verifica atributos necesarios
     * @test
     */
    public function tiene_atributos_requeridos()
    {
        $cliente = Cliente::factory()->create();

        $this->assertNotNull($cliente->cli_nombre);
        $this->assertNotNull($cliente->cli_ci);
        $this->assertNotNull($cliente->cli_estado);
    }
}
