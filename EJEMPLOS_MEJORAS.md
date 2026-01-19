# 💡 Ejemplos Concretos de Mejoras - VitalFarma

Este documento muestra ejemplos específicos de cómo mejorar el código actual.

---

## 1. 🔧 MEJORAR MODELOS ELOQUENT

### ❌ ANTES (Actual)
```php
// app/Models/Producto.php
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    use HasFactory;
}
```

### ✅ DESPUÉS (Mejorado)
```php
// app/Models/Producto.php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Producto extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'productos';

    protected $fillable = [
        'prod_nombre',
        'prod_cantidad',
        'prod_precio_compra',
        'prod_precio_venta',
        'prod_estado',
        'prod_fecha_reg',
        'prod_fecha_vencimiento',
        'idcategoria',
        'idpresentacione',
        'idproveedore',
    ];

    protected $casts = [
        'prod_cantidad' => 'integer',
        'prod_precio_compra' => 'decimal:2',
        'prod_precio_venta' => 'decimal:2',
        'prod_fecha_reg' => 'date',
        'prod_fecha_vencimiento' => 'date',
    ];

    protected $dates = [
        'prod_fecha_reg',
        'prod_fecha_vencimiento',
    ];

    // Relaciones
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'idcategoria');
    }

    public function presentacion(): BelongsTo
    {
        return $this->belongsTo(Presentacione::class, 'idpresentacione');
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedore::class, 'idproveedore');
    }

    public function compras()
    {
        return $this->hasMany(Compra::class, 'idproductos');
    }

    // Scopes
    public function scopeActivos($query)
    {
        return $query->where('prod_estado', 'ACTIVO');
    }

    public function scopeNoEliminados($query)
    {
        return $query->where('prod_estado', '!=', 'ELIMINADO');
    }

    public function scopeConStock($query)
    {
        return $query->where('prod_cantidad', '>', 0);
    }

    // Accessors
    public function getNombreCompletoAttribute(): string
    {
        return "{$this->prod_nombre} - {$this->categoria->ca_nombre}";
    }

    // Mutators
    public function setProdNombreAttribute($value): void
    {
        $this->attributes['prod_nombre'] = mb_strtoupper($value, 'utf-8');
    }
}
```

---

## 2. 📝 CREAR FORM REQUESTS PARA VALIDACIÓN

### ❌ ANTES (Actual)
```php
// app/Http/Controllers/productoController.php
public function nuevoRegistroProducto(Request $request) {
    $idcategoria = $request->post('Categoria');
    $idpresentacione = $request->post('Presentacion');
    // Sin validación...
}
```

### ✅ DESPUÉS (Mejorado)
```php
// app/Http/Requests/StoreProductoRequest.php
<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // O verificar permisos específicos
    }

    public function rules(): array
    {
        return [
            'prod_nombre' => 'required|string|max:255|unique:productos,prod_nombre',
            'prod_cantidad' => 'required|integer|min:0',
            'prod_precio_compra' => 'required|numeric|min:0',
            'prod_precio_venta' => 'required|numeric|min:0|gte:prod_precio_compra',
            'prod_fecha_vencimiento' => 'required|date|after:today',
            'Categoria' => [
                'required',
                'integer',
                Rule::exists('categorias', 'id')->where('ca_estado', 'ACTIVO')
            ],
            'Presentacion' => [
                'required',
                'integer',
                Rule::exists('presentaciones', 'id')->where('pre_estado', 'ACTIVO')
            ],
            'idproveedore' => [
                'required',
                'integer',
                Rule::exists('proveedores', 'id')->where('pro_estado', 'ACTIVO')
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'prod_nombre.required' => 'El nombre del producto es obligatorio.',
            'prod_nombre.unique' => 'Este producto ya existe.',
            'prod_precio_venta.gte' => 'El precio de venta debe ser mayor o igual al precio de compra.',
            'prod_fecha_vencimiento.after' => 'La fecha de vencimiento debe ser futura.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'prod_nombre' => mb_strtoupper($this->prod_nombre ?? '', 'utf-8'),
        ]);
    }
}
```

```php
// app/Http/Controllers/productoController.php
public function nuevoRegistroProducto(StoreProductoRequest $request)
{
    try {
        DB::beginTransaction();

        $producto = Producto::create([
            'prod_nombre' => $request->prod_nombre,
            'prod_cantidad' => $request->prod_cantidad,
            'prod_precio_compra' => $request->prod_precio_compra,
            'prod_precio_venta' => $request->prod_precio_venta,
            'prod_estado' => 'ACTIVO',
            'prod_fecha_reg' => now(),
            'prod_fecha_vencimiento' => $request->prod_fecha_vencimiento,
            'idcategoria' => $request->Categoria,
            'idpresentacione' => $request->Presentacion,
            'idproveedore' => $request->idproveedore,
        ]);

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Producto creado exitosamente.',
            'data' => $producto
        ], 201);

    } catch (\Exception $e) {
        DB::rollBack();
        \Log::error('Error al crear producto: ' . $e->getMessage());
        
        return response()->json([
            'success' => false,
            'message' => 'Error al crear el producto. Por favor, intente nuevamente.'
        ], 500);
    }
}
```

---

## 3. 🏗️ IMPLEMENTAR REPOSITORY PATTERN

### ✅ CREAR REPOSITORY
```php
// app/Repositories/ProductoRepository.php
<?php
namespace App\Repositories;

use App\Models\Producto;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ProductoRepository
{
    public function getAll(array $filters = []): Collection
    {
        $query = Producto::with(['categoria', 'presentacion', 'proveedor.laboratorio'])
            ->noEliminados();

        if (isset($filters['estado'])) {
            $query->where('prod_estado', $filters['estado']);
        }

        if (isset($filters['categoria'])) {
            $query->where('idcategoria', $filters['categoria']);
        }

        return $query->get();
    }

    public function getById(int $id): ?Producto
    {
        return Producto::with(['categoria', 'presentacion', 'proveedor.laboratorio'])
            ->findOrFail($id);
    }

    public function create(array $data): Producto
    {
        return Producto::create($data);
    }

    public function update(int $id, array $data): bool
    {
        $producto = Producto::findOrFail($id);
        return $producto->update($data);
    }

    public function delete(int $id): bool
    {
        $producto = Producto::findOrFail($id);
        $producto->prod_estado = 'ELIMINADO';
        return $producto->save();
    }

    public function cambiarEstado(int $id, string $estado): bool
    {
        $producto = Producto::findOrFail($id);
        $producto->prod_estado = $estado;
        return $producto->save();
    }

    public function buscarPorNombre(string $nombre): ?Producto
    {
        return Producto::where('prod_nombre', $nombre)
            ->activos()
            ->first();
    }
}
```

---

## 4. 🎯 CREAR SERVICES PARA LÓGICA DE NEGOCIO

### ✅ CREAR SERVICE
```php
// app/Services/ProductoService.php
<?php
namespace App\Services;

use App\Repositories\ProductoRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductoService
{
    protected ProductoRepository $productoRepository;

    public function __construct(ProductoRepository $productoRepository)
    {
        $this->productoRepository = $productoRepository;
    }

    public function crearProducto(array $data): array
    {
        try {
            DB::beginTransaction();

            $producto = $this->productoRepository->create([
                'prod_nombre' => $data['prod_nombre'],
                'prod_cantidad' => $data['prod_cantidad'],
                'prod_precio_compra' => $data['prod_precio_compra'],
                'prod_precio_venta' => $data['prod_precio_venta'],
                'prod_estado' => 'ACTIVO',
                'prod_fecha_reg' => now(),
                'prod_fecha_vencimiento' => $data['prod_fecha_vencimiento'],
                'idcategoria' => $data['idcategoria'],
                'idpresentacione' => $data['idpresentacione'],
                'idproveedore' => $data['idproveedore'],
            ]);

            DB::commit();

            Log::info('Producto creado', ['producto_id' => $producto->id]);

            return [
                'success' => true,
                'message' => 'Producto creado exitosamente.',
                'data' => $producto->load(['categoria', 'presentacion', 'proveedor'])
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al crear producto', [
                'error' => $e->getMessage(),
                'data' => $data
            ]);

            return [
                'success' => false,
                'message' => 'Error al crear el producto.',
                'error' => config('app.debug') ? $e->getMessage() : null
            ];
        }
    }

    public function actualizarProducto(int $id, array $data): array
    {
        try {
            DB::beginTransaction();

            $producto = $this->productoRepository->getById($id);
            
            $this->productoRepository->update($id, $data);

            DB::commit();

            Log::info('Producto actualizado', ['producto_id' => $id]);

            return [
                'success' => true,
                'message' => 'Producto actualizado exitosamente.',
                'data' => $producto->fresh(['categoria', 'presentacion', 'proveedor'])
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al actualizar producto', [
                'producto_id' => $id,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Error al actualizar el producto.',
                'error' => config('app.debug') ? $e->getMessage() : null
            ];
        }
    }

    public function eliminarProducto(int $id): array
    {
        try {
            $this->productoRepository->delete($id);

            Log::info('Producto eliminado', ['producto_id' => $id]);

            return [
                'success' => true,
                'message' => 'Producto eliminado exitosamente.'
            ];

        } catch (\Exception $e) {
            Log::error('Error al eliminar producto', [
                'producto_id' => $id,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Error al eliminar el producto.'
            ];
        }
    }
}
```

---

## 5. 🎮 REFACTORIZAR CONTROLADOR

### ❌ ANTES (Actual)
```php
// app/Http/Controllers/productoController.php
public function listaProducto()
{  
    $tipo_p = DB::table('presentaciones')->where('pre_estado', '=', 'ACTIVO')->get();
    $tipo_pro = DB::table('proveedores')->where('pro_estado', '=', 'ACTIVO')->get();
    $tipo_c = DB::table('categorias')->where('ca_estado', '=', 'ACTIVO')->get();
    $tipo_l = DB::table('laboratorios')->where('la_estado', '=', 'ACTIVO')->get();

    $lis_producto=DB::select("SELECT productos.id as idproducto,productos.*,categorias.*,presentaciones.*,proveedores.*,laboratorios.*  FROM productos
    INNER JOIN categorias ON productos.idcategoria = categorias.id
     INNER JOIN presentaciones ON productos.idpresentacione = presentaciones.id
    INNER JOIN proveedores ON productos.idproveedore = proveedores.id
    INNER JOIN laboratorios ON proveedores.laboratorios_id = laboratorios.id
    WHERE productos.prod_estado!='ELIMINADO' ");

    return view('productos.listaProducto_index', compact('tipo_p','tipo_pro','tipo_c','tipo_l', 'lis_producto'));
}
```

### ✅ DESPUÉS (Mejorado)
```php
// app/Http/Controllers/ProductoController.php
<?php
namespace App\Http\Controllers;

use App\Http\Requests\StoreProductoRequest;
use App\Http\Requests\UpdateProductoRequest;
use App\Services\ProductoService;
use App\Repositories\ProductoRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductoController extends Controller
{
    protected ProductoService $productoService;
    protected ProductoRepository $productoRepository;

    public function __construct(
        ProductoService $productoService,
        ProductoRepository $productoRepository
    ) {
        $this->productoService = $productoService;
        $this->productoRepository = $productoRepository;
    }

    public function index(): View
    {
        try {
            $productos = $this->productoRepository->getAll();
            
            // Obtener datos para formularios
            $presentaciones = \App\Models\Presentacione::activos()->get();
            $proveedores = \App\Models\Proveedore::activos()->get();
            $categorias = \App\Models\Categoria::activos()->get();
            $laboratorios = \App\Models\Laboratorio::activos()->get();

            return view('productos.index', compact(
                'productos',
                'presentaciones',
                'proveedores',
                'categorias',
                'laboratorios'
            ));

        } catch (\Exception $e) {
            \Log::error('Error al listar productos: ' . $e->getMessage());
            
            return back()->with('error', 'Error al cargar la lista de productos.');
        }
    }

    public function store(StoreProductoRequest $request): JsonResponse
    {
        $result = $this->productoService->crearProducto($request->validated());

        if ($result['success']) {
            return response()->json($result, 201);
        }

        return response()->json($result, 500);
    }

    public function update(UpdateProductoRequest $request, int $id): JsonResponse
    {
        $result = $this->productoService->actualizarProducto($id, $request->validated());

        if ($result['success']) {
            return response()->json($result);
        }

        return response()->json($result, 500);
    }

    public function destroy(int $id): JsonResponse
    {
        $result = $this->productoService->eliminarProducto($id);

        if ($result['success']) {
            return response()->json($result);
        }

        return response()->json($result, 500);
    }

    public function cambiarEstado(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'estado' => 'required|in:ACTIVO,INACTIVO'
        ]);

        $producto = $this->productoRepository->getById($id);
        $nuevoEstado = $producto->prod_estado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO';
        
        $this->productoRepository->cambiarEstado($id, $nuevoEstado);

        return response()->json([
            'success' => true,
            'message' => 'Estado actualizado correctamente.',
            'nuevo_estado' => $nuevoEstado
        ]);
    }
}
```

---

## 6. 🛣️ MEJORAR RUTAS

### ❌ ANTES (Actual)
```php
// routes/web.php
Route::get('/listaProducto', [productoController::class, 'listaProducto']);
Route::post('/nuevoRegistroProducto', [productoController::class, 'nuevoRegistroProducto']);
Route::post('/editarRegistroProducto', [productoController::class, 'editarRegistroProducto']);
Route::post('/eliminarProducto', [productoController::class, 'eliminarProducto']);
```

### ✅ DESPUÉS (Mejorado)
```php
// routes/web.php
use App\Http\Controllers\ProductoController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    
    // Productos - Resource Controller
    Route::resource('productos', ProductoController::class)->except(['show']);
    
    // Rutas adicionales para productos
    Route::post('productos/{id}/cambiar-estado', [ProductoController::class, 'cambiarEstado'])
        ->name('productos.cambiar-estado');
    
    Route::post('productos/buscar-proveedores', [ProductoController::class, 'buscarProveedores'])
        ->name('productos.buscar-proveedores');
    
    // Reportes
    Route::get('productos/reporte/excel', [ProductoController::class, 'reporteExcel'])
        ->name('productos.reporte.excel');
    
    Route::get('productos/reporte/pdf', [ProductoController::class, 'reportePdf'])
        ->name('productos.reporte.pdf');
});
```

---

## 7. 📊 MEJORAR QUERIES CON ELOQUENT

### ❌ ANTES (Actual)
```php
$lis_producto=DB::select("SELECT productos.id as idproducto,productos.*,categorias.*,presentaciones.*,proveedores.*,laboratorios.*  FROM productos
INNER JOIN categorias ON productos.idcategoria = categorias.id
 INNER JOIN presentaciones ON productos.idpresentacione = presentaciones.id
INNER JOIN proveedores ON productos.idproveedore = proveedores.id
INNER JOIN laboratorios ON proveedores.laboratorios_id = laboratorios.id
WHERE productos.prod_estado!='ELIMINADO' ");
```

### ✅ DESPUÉS (Mejorado)
```php
$productos = Producto::with([
    'categoria',
    'presentacion',
    'proveedor.laboratorio'
])
->noEliminados()
->get();
```

---

## 8. 🎨 MEJORAR VISTAS CON COMPONENTES BLADE

### ❌ ANTES (Actual)
```blade
<td>
  <?php if($value2->prod_estado=='ACTIVO'){ ?>
    <span style="border: white 8px ridge;background:#008000;color:#fff">ACTIVO</span>
  <?php }else{ ?>
    <span style="border: white 8px ridge;background:#ff0000;color:#fff">INACTIVO</span>
  <?php } ?>
</td>
```

### ✅ DESPUÉS (Mejorado)
```blade
{{-- resources/views/components/badge-estado.blade.php --}}
@props(['estado'])

@if($estado === 'ACTIVO')
    <span class="badge bg-success">{{ $estado }}</span>
@elseif($estado === 'INACTIVO')
    <span class="badge bg-danger">{{ $estado }}</span>
@else
    <span class="badge bg-secondary">{{ $estado }}</span>
@endif
```

```blade
{{-- Uso en la vista --}}
<td>
    <x-badge-estado :estado="$producto->prod_estado" />
</td>
```

---

## 9. 📝 CREAR README PROFESIONAL

### ✅ EJEMPLO DE README.md
```markdown
# 💊 VitalFarma - Sistema de Gestión Farmacéutica

Sistema completo de gestión para farmacias que permite administrar productos, clientes, proveedores, ventas y generar reportes.

## 🚀 Características

- ✅ Gestión de productos farmacéuticos
- ✅ Control de inventario y stock
- ✅ Gestión de clientes
- ✅ Gestión de proveedores y laboratorios
- ✅ Sistema de ventas
- ✅ Reportes en Excel y PDF
- ✅ Panel de administración

## 📋 Requisitos

- PHP >= 8.1
- Composer
- Node.js >= 16
- MySQL >= 8.0 o PostgreSQL >= 13

## 🔧 Instalación

1. Clonar el repositorio
```bash
git clone https://github.com/tu-usuario/vitalfarma.git
cd vitalfarma
```

2. Instalar dependencias
```bash
composer install
npm install
```

3. Configurar entorno
```bash
cp .env.example .env
php artisan key:generate
```

4. Configurar base de datos en `.env`
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=vitalfarma
DB_USERNAME=root
DB_PASSWORD=
```

5. Ejecutar migraciones
```bash
php artisan migrate --seed
```

6. Compilar assets
```bash
npm run dev
# o para producción
npm run build
```

7. Iniciar servidor
```bash
php artisan serve
```

## 📚 Documentación

Ver [DOCUMENTACION.md](DOCUMENTACION.md) para más detalles.

## 🧪 Testing

```bash
php artisan test
```

## 📄 Licencia

MIT License

## 👥 Contribuidores

- Tu Nombre

## 📞 Soporte

Para soporte, envía un email a soporte@vitalfarma.com
```

---

## 10. 🧪 CREAR TESTS

### ✅ EJEMPLO DE TEST
```php
// tests/Feature/ProductoTest.php
<?php
namespace Tests\Feature;

use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_puede_listar_productos(): void
    {
        Producto::factory()->count(5)->create();

        $response = $this->getJson('/api/productos');

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data');
    }

    public function test_puede_crear_producto(): void
    {
        $data = [
            'prod_nombre' => 'Paracetamol 500mg',
            'prod_cantidad' => 100,
            'prod_precio_compra' => 5.50,
            'prod_precio_venta' => 8.00,
            'prod_fecha_vencimiento' => now()->addYear(),
            'Categoria' => 1,
            'Presentacion' => 1,
            'idproveedore' => 1,
        ];

        $response = $this->postJson('/api/productos', $data);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('productos', [
            'prod_nombre' => 'PARACETAMOL 500MG'
        ]);
    }
}
```

---

Estos ejemplos muestran cómo transformar el código actual en código profesional y mantenible. 🚀
