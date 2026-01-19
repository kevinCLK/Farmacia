# 🔐 FASE 3: SEGURIDAD Y CALIDAD - PLAN DETALLADO

**Estado**: 🚀 En Inicio  
**Fecha**: 15 de Enero de 2026  
**Duración Estimada**: 2-3 semanas  
**Prioridad**: ⭐⭐⭐ Alta

---

## 📋 OBJETIVOS FASE 3

Consolidar VitalFarma como aplicación profesional mediante:
1. **Testing exhaustivo** (Unit + Feature + Integration)
2. **Seguridad reforzada** (Rate Limiting, Policies, Autorización)
3. **Performance optimizado** (Queries, Índices, Caching)
4. **Documentación API** (Swagger/OpenAPI)
5. **Monitoreo profesional** (Logging, Auditoría)

---

## 🎯 TAREAS PRINCIPALES

### BLOQUE 1: TESTING (Semana 1)

#### 1.1 Configuration PHPUnit
**Objetivo**: Configurar infraestructura de testing

```php
// phpunit.xml (revisar/actualizar)
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="https://schema.phpunit.de/9.5/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
         verbose="true"
         failOnRisky="true"
         failOnWarning="true">
    <testsuites>
        <testsuite name="Unit">
            <directory suffix="Test.php">./tests/Unit</directory>
        </testsuite>
        <testsuite name="Feature">
            <directory suffix="Test.php">./tests/Feature</directory>
        </testsuite>
    </testsuites>
    
    <coverage processUncoveredFiles="true">
        <include>
            <directory suffix=".php">./app</directory>
        </include>
        <exclude>
            <directory>./app/Console</directory>
            <directory>./app/Http/Middleware</directory>
        </exclude>
    </coverage>
</phpunit>
```

**Tareas**:
- [x] Verificar phpunit.xml existe
- [ ] Configurar coverage al 70%
- [ ] Crear carpetas tests/Unit y tests/Feature
- [ ] Ejecutar: `php artisan migrate --env=testing`

#### 1.2 Unit Tests - Modelos
**Objetivo**: Tests para modelos Eloquent

**Archivos a crear**:
- `tests/Unit/Models/ProductoTest.php`
- `tests/Unit/Models/ClienteTest.php`
- `tests/Unit/Models/VentaTest.php`
- `tests/Unit/Models/CategoriaTest.php`

**Ejemplo ProductoTest.php**:
```php
<?php

namespace Tests\Unit\Models;

use Tests\TestCase;
use App\Models\Producto;
use App\Models\Categoria;
use App\Models\Presentacione;

class ProductoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Setup para tests
    }

    /** @test */
    public function puede_crear_producto()
    {
        $producto = Producto::factory()->create([
            'nombre' => 'Paracetamol 500mg',
            'precio_compra' => 10,
            'precio_venta' => 15,
        ]);

        $this->assertDatabaseHas('productos', [
            'nombre' => 'Paracetamol 500mg'
        ]);
    }

    /** @test */
    public function validar_precio_venta_mayor_compra()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        Producto::create([
            'nombre' => 'Test',
            'precio_compra' => 20,
            'precio_venta' => 10, // Inválido
            'cantidad' => 0,
            'lote' => 'TEST001'
        ]);
    }

    /** @test */
    public function scopes_activos_funcionan()
    {
        $activo = Producto::factory()->create(['estado' => 'ACTIVO']);
        $inactivo = Producto::factory()->create(['estado' => 'INACTIVO']);

        $resultado = Producto::activos()->get();
        
        $this->assertTrue($resultado->contains($activo));
        $this->assertFalse($resultado->contains($inactivo));
    }
}
```

**Cobertura esperada**: 30 tests mínimo

#### 1.3 Feature Tests - Controladores
**Objetivo**: Tests de flujos completos

**Archivos a crear**:
- `tests/Feature/Controllers/ClienteControllerTest.php`
- `tests/Feature/Controllers/VentaControllerTest.php`
- `tests/Feature/Controllers/ProductoControllerTest.php`

**Ejemplo ClienteControllerTest.php**:
```php
<?php

namespace Tests\Feature\Controllers;

use Tests\TestCase;
use App\Models\User;
use App\Models\Cliente;

class ClienteControllerTest extends TestCase
{
    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function lista_clientes_requiere_autenticacion()
    {
        $response = $this->getJson('/api/clientes');
        $response->assertUnauthorized();
    }

    /** @test */
    public function usuario_autenticado_puede_listar_clientes()
    {
        Cliente::factory(3)->create(['estado' => 'ACTIVO']);

        $response = $this->actingAs($this->user)
                         ->getJson('/api/clientes');

        $response->assertOk()
                 ->assertJsonCount(3, 'data');
    }

    /** @test */
    public function crear_cliente_con_validacion()
    {
        $response = $this->actingAs($this->user)
                         ->postJson('/api/clientes', [
                             'nombre' => 'Juan Pérez',
                             'ci' => '12345678',
                             'email' => 'juan@example.com',
                             'telefono' => '987654321',
                             'direccion' => 'Calle Principal 123'
                         ]);

        $response->assertCreated()
                 ->assertJsonStructure(['data' => ['id', 'nombre', 'ci']]);
    }
}
```

**Cobertura esperada**: 25 tests mínimo

#### 1.4 Service Tests
**Objetivo**: Tests para servicios

**Archivos a crear**:
- `tests/Unit/Services/ProductoServiceTest.php`
- `tests/Unit/Services/VentaServiceTest.php`
- `tests/Unit/Services/ReporteServiceTest.php`

---

### BLOQUE 2: SEGURIDAD (Semana 1-2)

#### 2.1 Authorization Policies
**Objetivo**: Implementar control de acceso granular

**Archivos a crear**:
- `app/Policies/ProductoPolicy.php`
- `app/Policies/ClientePolicy.php`
- `app/Policies/VentaPolicy.php`
- `app/Policies/ProveedorPolicy.php`

**Ejemplo ProductoPolicy.php**:
```php
<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Producto;

class ProductoPolicy
{
    /**
     * Determina si el usuario puede ver todos los productos
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('productos.ver');
    }

    /**
     * Determina si el usuario puede ver un producto específico
     */
    public function view(User $user, Producto $producto): bool
    {
        return $user->hasPermission('productos.ver');
    }

    /**
     * Determina si el usuario puede crear un producto
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('productos.crear');
    }

    /**
     * Determina si el usuario puede editar un producto
     */
    public function update(User $user, Producto $producto): bool
    {
        return $user->hasPermission('productos.editar')
               && ($user->is_admin || $user->id === $producto->creado_por);
    }

    /**
     * Determina si el usuario puede eliminar un producto
     */
    public function delete(User $user, Producto $producto): bool
    {
        return $user->hasPermission('productos.eliminar')
               && $user->is_admin;
    }

    /**
     * Determina si el usuario puede restaurar un producto eliminado
     */
    public function restore(User $user, Producto $producto): bool
    {
        return $user->hasPermission('productos.restaurar') && $user->is_admin;
    }
}
```

**Tarea**:
- [ ] Crear 4 policies (Producto, Cliente, Venta, Proveedor)
- [ ] Registrar en AuthServiceProvider
- [ ] Usar `$this->authorize()` en controladores

#### 2.2 Rate Limiting
**Objetivo**: Proteger API de abuso

**En routes/api.php**:
```php
// Rate limiting middleware
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    // Rutas públicas (60 requests por minuto)
});

Route::middleware(['auth:sanctum', 'throttle:30,1'])->group(function () {
    // Rutas sensibles (30 requests por minuto)
    Route::post('/compras', [VentaController::class, 'store']);
    Route::delete('/productos/{id}', [ProductoController::class, 'destroy']);
});
```

**Tareas**:
- [ ] Aplicar throttle a todas las rutas API
- [ ] Crear custom rate limiter si es necesario
- [ ] Configurar en config/throttle.php

#### 2.3 Input Sanitization y XSS Protection
**Objetivo**: Proteger contra inyección

**En Form Requests**:
```php
protected function passedValidation()
{
    // Sanitizar inputs
    $this->merge([
        'nombre' => htmlspecialchars(trim($this->nombre)),
        'email' => strtolower(trim($this->email)),
        'telefono' => preg_replace('/[^0-9]/', '', $this->telefono),
    ]);
}
```

**Tareas**:
- [ ] Actualizar todos los Form Requests con sanitización
- [ ] Verificar middleware CSRF activo
- [ ] Validar CORS configurado

---

### BLOQUE 3: PERFORMANCE (Semana 2)

#### 3.1 Optimización de Queries
**Objetivo**: Eliminar N+1 problems

**Auditar en controllers**:
```php
// ❌ MAL (N+1 problem)
$clientes = Cliente::all();
foreach ($clientes as $cliente) {
    echo $cliente->compras()->count(); // Query por cada cliente
}

// ✅ BIEN (Eager loading)
$clientes = Cliente::with('compras')->get();
foreach ($clientes as $cliente) {
    echo $cliente->compras->count(); // Sin queries adicionales
}
```

**Tareas**:
- [ ] Revisar ClienteController → agregar `with(['compras', 'ciudad'])`
- [ ] Revisar VentaController → agregar `with(['cliente', 'productos'])`
- [ ] Revisar ProductoController → agregar `with(['categoria', 'proveedor'])`
- [ ] Crear test para N+1 detection

#### 3.2 Database Indexes
**Objetivo**: Optimizar búsquedas

**Crear migration**:
```php
// database/migrations/2026_01_15_add_indexes.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIndexes extends Migration
{
    public function up()
    {
        // Índices en búsquedas frecuentes
        Schema::table('clientes', function (Blueprint $table) {
            $table->index('ci');
            $table->index('email');
            $table->index('estado');
        });

        Schema::table('productos', function (Blueprint $table) {
            $table->index('nombre');
            $table->index('categoria_id');
            $table->index('estado');
        });

        Schema::table('compras', function (Blueprint $table) {
            $table->index('cliente_id');
            $table->index('producto_id');
            $table->index('created_at');
        });

        Schema::table('proveedores', function (Blueprint $table) {
            $table->index('laboratorio_id');
            $table->index('estado');
        });
    }
}
```

**Tareas**:
- [ ] Crear migration con índices
- [ ] Ejecutar migration: `php artisan migrate`
- [ ] Verificar índices en BD

#### 3.3 Caching Implementation
**Objetivo**: Cachear queries frecuentes

**En Services**:
```php
public function obtenerResumenFinanciero($id)
{
    $cacheKey = "producto_resumen_{$id}";
    
    return Cache::remember($cacheKey, now()->addHours(24), function () use ($id) {
        return [
            'ganancia_unitaria' => $this->repo->getGancia($id),
            'valor_inventario' => $this->repo->getValorInventario($id),
            'ingresos_potenciales' => $this->repo->getIngresosPotenciales($id),
        ];
    });
}
```

**Tareas**:
- [ ] Implementar cache en 5 métodos principales
- [ ] Crear event listener para invalidar cache
- [ ] Usar Redis/Memcached si disponible

#### 3.4 Paginación
**Objetivo**: Implementar en todos los listados

**En controllers**:
```php
public function listaCliente()
{
    try {
        $clientes = $this->repository->paginate(15);
        
        return response()->json([
            'success' => true,
            'data' => $clientes->items(),
            'pagination' => [
                'total' => $clientes->total(),
                'per_page' => $clientes->perPage(),
                'current_page' => $clientes->currentPage(),
                'last_page' => $clientes->lastPage(),
            ]
        ]);
    } catch (\Exception $e) {
        Log::error('Error listando clientes', ['error' => $e->getMessage()]);
        return response()->json(['success' => false, 'message' => 'Error al listar'], 500);
    }
}
```

**Tareas**:
- [ ] Actualizar todos los listados con paginación
- [ ] Configurar default per_page = 15
- [ ] Permitir custom per_page (max 100)

---

### BLOQUE 4: DOCUMENTATION (Semana 2-3)

#### 4.1 Swagger/OpenAPI Setup
**Objetivo**: Generar documentación API interactiva

**Instalar L5-Swagger**:
```bash
composer require darkaonline/l5-swagger
php artisan vendor:publish --provider="L5Swagger\L5SwaggerServiceProvider"
```

**Crear anotaciones en controladores**:
```php
/**
 * @OA\Get(
 *     path="/api/clientes",
 *     summary="Listar clientes",
 *     description="Retorna lista paginada de clientes activos",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(
 *         name="per_page",
 *         in="query",
 *         description="Registros por página",
 *         @OA\Schema(type="integer", default=15)
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Lista de clientes",
 *         @OA\JsonContent(type="object", example={"success":true})
 *     )
 * )
 */
public function listaCliente()
{
    // Implementación
}
```

**Tareas**:
- [ ] Instalar L5-Swagger
- [ ] Crear OpenAPI spec base
- [ ] Documentar 5 endpoints principales
- [ ] Generar: `php artisan l5-swagger:generate`

---

### BLOQUE 5: MONITORING (Semana 3)

#### 5.1 Structured Logging
**Objetivo**: Logging profesional

**En config/logging.php**:
```php
'channels' => [
    'single' => [
        'driver' => 'single',
        'path' => storage_path('logs/laravel.log'),
        'level' => env('LOG_LEVEL', 'debug'),
        'days' => 14,
    ],
    'audit' => [
        'driver' => 'single',
        'path' => storage_path('logs/audit.log'),
        'level' => 'info',
        'days' => 30,
    ],
],
```

**En servicios**:
```php
public function procesarVenta($id_cliente, $id_producto, $cantidad)
{
    Log::info('Iniciando procesamiento de venta', [
        'cliente_id' => $id_cliente,
        'producto_id' => $id_producto,
        'cantidad' => $cantidad,
        'usuario_id' => auth()->id(),
    ]);

    try {
        // Lógica
        
        Log::info('Venta procesada exitosamente', [
            'venta_id' => $venta->id,
            'total' => $venta->total,
        ]);
    } catch (\Exception $e) {
        Log::error('Error procesando venta', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
            'usuario_id' => auth()->id(),
        ]);
    }
}
```

**Tareas**:
- [ ] Crear canal 'audit' para operaciones críticas
- [ ] Implementar structured logging en 5 servicios
- [ ] Crear script para análisis de logs

#### 5.2 Audit Trail
**Objetivo**: Tracking de cambios importantes

**Crear modelo Audit**:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Audit extends Model
{
    protected $fillable = [
        'user_id',
        'action',
        'model',
        'model_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
```

**Tareas**:
- [ ] Crear migration para audits
- [ ] Crear middleware para registrar operaciones
- [ ] Configurar timestamps automáticos

---

## 📊 MÉTRICAS DE ÉXITO

| Métrica | Objetivo | Estado |
|---------|----------|--------|
| Cobertura de tests | >70% | 🔄 In Progress |
| Rate limiting | Implementado | 🔄 In Progress |
| Policies | 4 implementadas | 🔄 In Progress |
| Queries N+1 | 0 encontradas | 🔄 In Progress |
| Indexes | 10+ agregados | 🔄 In Progress |
| Cache hits | >80% en queries | 🔄 In Progress |
| Documentation | 100% de endpoints | 🔄 In Progress |
| Audit logs | Todas operaciones | 🔄 In Progress |

---

## 🗓️ CRONOGRAMA ESTIMADO

| Semana | Tarea | Duración |
|--------|-------|----------|
| **Semana 1** | Testing (Unit + Feature) | 5 días |
| **Semana 1-2** | Seguridad (Policies, Rate Limiting) | 5 días |
| **Semana 2** | Performance (Queries, Indexes, Cache) | 5 días |
| **Semana 2-3** | Documentation (Swagger) | 3 días |
| **Semana 3** | Monitoring (Logging, Audit) | 3 días |
| **Buffer** | Ajustes y optimizaciones | 2 días |

**Total estimado**: 15-21 días laborables

---

## ✅ CHECKLIST FINAL FASE 3

### Testing
- [ ] PHPUnit configurado
- [ ] 30+ Unit Tests
- [ ] 25+ Feature Tests
- [ ] >70% cobertura

### Seguridad
- [ ] 4 Policies implementadas
- [ ] Rate limiting en todas las rutas
- [ ] Sanitización completa
- [ ] CSRF verificado

### Performance
- [ ] N+1 problems eliminados
- [ ] 10+ indexes agregados
- [ ] Cache en 5 métodos
- [ ] Paginación en 8 endpoints

### Documentation
- [ ] Swagger configurado
- [ ] 10+ endpoints documentados
- [ ] OpenAPI spec generado

### Monitoring
- [ ] Logging estructurado
- [ ] Audit trail implementado
- [ ] 3 canales de logs
- [ ] Queries lentas monitoreadas

---

## 🎯 PRÓXIMAS ACCIONES

1. ✅ **Revisar** este plan
2. ✅ **Confirmar** cambios necesarios
3. 🚀 **Comenzar** Bloque 1 (Testing)
4. 📝 **Documentar** cada implementación

---

**Estado**: 🚀 LISTO PARA COMENZAR  
**Última actualización**: 15 de Enero de 2026
