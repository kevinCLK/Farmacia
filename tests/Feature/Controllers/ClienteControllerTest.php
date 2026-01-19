<?php

namespace Tests\Feature\Controllers;

use Tests\TestCase;
use App\Models\User;
use App\Models\Cliente;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ClienteControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /**
     * Verifica que lista de clientes requiere autenticación
     * @test
     */
    public function lista_clientes_requiere_autenticacion()
    {
        $response = $this->getJson('/api/clientes');

        $response->assertUnauthorized();
    }

    /**
     * Verifica que usuario autenticado puede listar clientes
     * @test
     */
    public function usuario_autenticado_puede_listar_clientes()
    {
        $clientesCreados = Cliente::factory(5)->create(['estado' => 'ACTIVO']);

        $response = $this->actingAs($this->user)
                         ->getJson('/api/clientes');

        $response->assertOk()
                 ->assertJsonStructure([
                     'success',
                     'data' => ['*' => ['id', 'nombre', 'ci', 'email']]
                 ]);
    }

    /**
     * Verifica que la lista retorna solo clientes activos
     * @test
     */
    public function lista_retorna_solo_clientes_activos()
    {
        Cliente::factory(3)->create(['estado' => 'ACTIVO']);
        Cliente::factory(2)->create(['estado' => 'INACTIVO']);

        $response = $this->actingAs($this->user)
                         ->getJson('/api/clientes');

        $response->assertOk();
        // Verificar que retorna 3 clientes (solo activos)
        $this->assertCount(3, $response->json('data'));
    }

    /**
     * Verifica que se puede buscar cliente por CI
     * @test
     */
    public function puede_buscar_cliente_por_ci()
    {
        $cliente = Cliente::factory()->create(['ci' => '12345678']);

        $response = $this->actingAs($this->user)
                         ->getJson('/api/clientes/buscar-ci?ci=12345678');

        $response->assertOk()
                 ->assertJsonPath('data.id', $cliente->id)
                 ->assertJsonPath('data.ci', '12345678');
    }

    /**
     * Verifica que búsqueda por CI inexistente retorna error
     * @test
     */
    public function buscar_ci_inexistente_retorna_error()
    {
        $response = $this->actingAs($this->user)
                         ->getJson('/api/clientes/buscar-ci?ci=99999999');

        $response->assertNotFound()
                 ->assertJsonPath('success', false);
    }

    /**
     * Verifica que se puede crear cliente con validación
     * @test
     */
    public function puede_crear_cliente_con_validacion()
    {
        $response = $this->actingAs($this->user)
                         ->postJson('/api/clientes', [
                             'nombre' => 'Juan Pérez',
                             'ci' => '12345678',
                             'email' => 'juan@example.com',
                             'telefono' => '987654321',
                             'direccion' => 'Calle Principal 123',
                         ]);

        $response->assertCreated()
                 ->assertJsonStructure(['success', 'data' => ['id', 'nombre', 'ci']]);

        $this->assertDatabaseHas('clientes', [
            'ci' => '12345678',
            'nombre' => 'Juan Pérez',
        ]);
    }

    /**
     * Verifica que crear cliente sin datos requeridos falla
     * @test
     */
    public function crear_cliente_sin_datos_requeridos_falla()
    {
        $response = $this->actingAs($this->user)
                         ->postJson('/api/clientes', [
                             'nombre' => 'Juan',
                             // Falta CI, email, etc
                         ]);

        $response->assertUnprocessable()
                 ->assertJsonValidationErrors(['ci', 'email', 'telefono']);
    }

    /**
     * Verifica que CI duplicado falla
     * @test
     */
    public function crear_cliente_con_ci_duplicado_falla()
    {
        Cliente::factory()->create(['ci' => '12345678']);

        $response = $this->actingAs($this->user)
                         ->postJson('/api/clientes', [
                             'nombre' => 'Otro Cliente',
                             'ci' => '12345678', // Duplicado
                             'email' => 'otro@example.com',
                             'telefono' => '999999999',
                             'direccion' => 'Otra calle',
                         ]);

        $response->assertUnprocessable()
                 ->assertJsonValidationErrors('ci');
    }

    /**
     * Verifica que se puede actualizar cliente
     * @test
     */
    public function puede_actualizar_cliente()
    {
        $cliente = Cliente::factory()->create();

        $response = $this->actingAs($this->user)
                         ->putJson("/api/clientes/{$cliente->id}", [
                             'nombre' => 'Nombre Actualizado',
                             'email' => 'newemail@example.com',
                             'telefono' => '555555555',
                         ]);

        $response->assertOk()
                 ->assertJsonPath('data.nombre', 'Nombre Actualizado');

        $this->assertDatabaseHas('clientes', [
            'id' => $cliente->id,
            'nombre' => 'Nombre Actualizado',
        ]);
    }

    /**
     * Verifica que actualizar cliente inexistente retorna error
     * @test
     */
    public function actualizar_cliente_inexistente_retorna_error()
    {
        $response = $this->actingAs($this->user)
                         ->putJson('/api/clientes/99999', [
                             'nombre' => 'Otro Nombre',
                         ]);

        $response->assertNotFound();
    }

    /**
     * Verifica que se pueden obtener estadísticas del cliente
     * @test
     */
    public function puede_obtener_estadisticas_cliente()
    {
        $cliente = Cliente::factory()->create();
        
        // Crear compras simuladas
        \App\Models\Compra::factory(3)->create([
            'cliente_id' => $cliente->id,
            'total' => 100,
        ]);

        $response = $this->actingAs($this->user)
                         ->getJson("/api/clientes/{$cliente->id}/estadisticas");

        $response->assertOk()
                 ->assertJsonStructure([
                     'data' => ['gasto_total', 'numero_compras', 'promedio_compra']
                 ]);
    }

    /**
     * Verifica que se puede cambiar estado de cliente
     * @test
     */
    public function puede_cambiar_estado_cliente()
    {
        $cliente = Cliente::factory()->create(['estado' => 'ACTIVO']);

        $response = $this->actingAs($this->user)
                         ->patchJson("/api/clientes/{$cliente->id}/estado", [
                             'estado' => 'INACTIVO',
                         ]);

        $response->assertOk();
        $this->assertDatabaseHas('clientes', [
            'id' => $cliente->id,
            'estado' => 'INACTIVO',
        ]);
    }

    /**
     * Verifica que se puede eliminar (soft delete) cliente
     * @test
     */
    public function puede_eliminar_cliente()
    {
        $cliente = Cliente::factory()->create();

        $response = $this->actingAs($this->user)
                         ->deleteJson("/api/clientes/{$cliente->id}");

        $response->assertOk();
        $this->assertSoftDeleted('clientes', ['id' => $cliente->id]);
    }
}
