# 🚀 Guía de Uso - Mejoras Implementadas en VitalFarma

## 📖 Tabla de Contenidos
1. [Modelos Eloquent Mejorados](#modelos-eloquent-mejorados)
2. [Repository Pattern](#repository-pattern)
3. [Form Requests](#form-requests)
4. [Controladores Refactorizados](#controladores-refactorizados)
5. [Mejores Prácticas](#mejores-prácticas)

---

## 🏗️ Modelos Eloquent Mejorados

### Relaciones

**Antes (SIN mejoras):**
```php
// En controlador
$producto = DB::table('productos')->find(1);
$categoria = DB::table('categorias')->find($producto->idcategoria);
$proveedor = DB::table('proveedores')->find($producto->idproveedore);
```

**Después (CON mejoras):**
```php
// En controlador - mucho más limpio
$producto = Producto::with(['categoria', 'presentacion', 'proveedor'])->find(1);

// En vista
{{ $producto->categoria->ca_nombre }}
{{ $producto->proveedor->pro_nombre }}
```

### Scopes

**Antes:**
```php
$activos = DB::table('productos')
    ->where('prod_estado', 'ACTIVO')
    ->where('prod_cantidad', '>', 0)
    ->get();
```

**Después:**
```php
// Mucho más legible
$activos = Producto::activos()->conStock()->get();

// Búsquedas
$resultados = Producto::porNombre('aspirina')->activos()->get();

// Filtrados
$porCategoria = Producto::porCategoria(1)->noEliminados()->get();
```

### Accessors (Getters Automáticos)

```php
// En modelo:
public function getNombreCompletoAttribute(): string
{
    return "{$this->prod_nombre} - {$this->categoria->ca_nombre}";
}

// En vista:
{{ $producto->nombre_completo }} // Automático, sin llamar a función
```

### Mutators (Setters Automáticos)

```php
// En modelo:
public function setProdNombreAttribute($value): void
{
    $this->attributes['prod_nombre'] = mb_strtoupper($value, 'utf-8');
}

// En controlador - automáticamente convertirá a mayúsculas
$producto = Producto::create([
    'prod_nombre' => 'aspirina' // Se guardará como 'ASPIRINA'
]);
```

---

## 📚 Repository Pattern

### ¿Por qué usar Repositories?

1. **Abstracción de datos** - Cambiar de BD sin afectar controlador
2. **Reutilización** - Métodos usables en múltiples controladores
3. **Testing** - Fácil hacer mocks de Repositories
4. **Queries optimizadas** - Eager loading incluido automáticamente

### Uso en Controladores

```php
class ProductoControllerMejorado extends Controller
{
    protected ProductoRepository $productoRepository;

    public function __construct(ProductoRepository $productoRepository)
    {
        $this->productoRepository = $productoRepository; // Inyección de dependencia
    }

    public function listar()
    {
        // Obtener todos con filtros opcionales
        $productos = $this->productoRepository->getAll([
            'estado' => 'ACTIVO',
            'categoria' => request('categoria'),
            'nombre' => request('buscar'),
            'con_stock' => true,
            'paginate' => true // Retorna LengthAwarePaginator
        ]);

        return view('productos.lista', compact('productos'));
    }

    public function show($id)
    {
        // Con relaciones eager loaded
        $producto = $this->productoRepository->getById($id);

        return view('productos.detalle', compact('producto'));
    }

    public function store(StoreProductoRequest $request)
    {
        $producto = $this->productoRepository->create($request->validated());

        return response()->json($producto, 201);
    }

    public function update($id, UpdateProductoRequest $request)
    {
        $this->productoRepository->update($id, $request->validated());

        return response()->json(['success' => true]);
    }

    public function destroy($id)
    {
        $this->productoRepository->delete($id); // Soft delete

        return response()->json(['success' => true]);
    }

    public function bajoStock()
    {
        // Método específico del repositorio
        $productos = $this->productoRepository->conBajoStock(10);

        return view('productos.bajo-stock', compact('productos'));
    }

    public function proximosAVencer()
    {
        // Otro método específico
        $productos = $this->productoRepository->proximosAVencer(30);

        return view('productos.proximos-vencer', compact('productos'));
    }
}
```

### Métodos Disponibles en ProductoRepository

```php
// Obtención de datos
$repo->getAll(filters, paginate)          // Todos con filtros opcionales
$repo->getById(id)                        // Por ID con relaciones
$repo->buscarPorNombre(nombre)            // Búsqueda por nombre
$repo->getPorCategoria(id)                // Filtrar por categoría
$repo->getPorProveedor(id)                // Filtrar por proveedor

// Datos específicos
$repo->conBajoStock(minimo)               // Productos bajo stock
$repo->proximosAVencer(dias)              // Próximos a vencer
$repo->existePorNombre(nombre, exceptId)  // Verificar existencia

// Operaciones CRUD
$repo->create(data)                       // Crear
$repo->update(id, data)                   // Actualizar
$repo->delete(id)                         // Soft delete
$repo->cambiarEstado(id, estado)          // Cambiar estado

// Stock management
$repo->descontarStock(id, cantidad)       // Restar stock
$repo->incrementarStock(id, cantidad)     // Agregar stock
```

---

## ✅ Form Requests

### ¿Por qué usar Form Requests?

1. **Validación centralizada** - No en el controlador
2. **Mensajes personalizados** - En español, más claros
3. **Autorización** - Verificar permisos antes de validar
4. **Transformación de datos** - Normalizar antes de guardar

### Uso en Controladores

**Antes (Sin Form Requests):**
```php
public function store(Request $request)
{
    // Validación manual
    $request->validate([
        'prod_nombre' => 'required|unique:productos',
        'prod_cantidad' => 'required|integer|min:0',
    ]);

    // Crear con datos crudos
    Producto::create($request->all());

    return response()->json(['success' => true]);
}
```

**Después (Con Form Requests):**
```php
public function store(StoreProductoRequest $request)
{
    // Los datos YA están validados y normalizados
    $producto = Producto::create($request->validated());

    return response()->json($producto, 201);
}
```

### Form Requests Disponibles

| Request | Uso |
|---------|-----|
| `StoreProductoRequest` | Crear producto |
| `UpdateProductoRequest` | Editar producto |
| `StoreClienteRequest` | Crear cliente |
| `UpdateClienteRequest` | Editar cliente |
| `StoreCompraRequest` | Crear compra |
| `StoreCategoriaRequest` | Crear categoría |
| `StoreLaboratorioRequest` | Crear laboratorio |
| `StorePresentacionRequest` | Crear presentación |
| `StoreProveedorRequest` | Crear proveedor |
| `UpdateProveedorRequest` | Editar proveedor |

### Ejemplo: StoreProductoRequest

```php
// app/Http/Requests/StoreProductoRequest.php

public function rules(): array
{
    return [
        'prod_nombre' => 'required|unique:productos',
        'prod_cantidad' => 'required|integer|min:0',
        'prod_precio_venta' => 'required|gte:prod_precio_compra',
        'Categoria' => 'exists:categorias,id',
        'Presentacion' => 'exists:presentaciones,id',
        'idproveedore' => 'exists:proveedores,id',
    ];
}

public function messages(): array
{
    return [
        'prod_nombre.required' => 'El nombre del producto es obligatorio.',
        'prod_nombre.unique' => 'Este producto ya existe.',
        'prod_precio_venta.gte' => 'El precio de venta debe ser >= precio compra.',
        'Categoria.exists' => 'La categoría seleccionada no existe.',
    ];
}

protected function prepareForValidation(): void
{
    // Normalizar datos antes de validar
    $this->merge([
        'prod_nombre' => mb_strtoupper($this->prod_nombre),
    ]);
}
```

---

## 🎛️ Controladores Refactorizados

### Manejo de Errores Estructurado

**Antes:**
```php
public function store(Request $request)
{
    $producto = new Producto();
    $producto->prod_nombre = $request->prod_nombre;
    $producto->save();
    
    return response()->json(['success' => true]);
}
```

**Después:**
```php
public function store(StoreProductoRequest $request)
{
    try {
        DB::beginTransaction();

        $producto = $this->productoRepository->create(array_merge(
            $request->validated(),
            ['prod_estado' => 'ACTIVO', 'prod_fecha_reg' => now()]
        ));

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Producto creado exitosamente.',
            'data' => $producto
        ], 201);

    } catch (Exception $e) {
        DB::rollBack();
        Log::error('Error al crear producto: ' . $e->getMessage());

        return response()->json([
            'success' => false,
            'message' => 'Error al crear el producto.'
        ], 500);
    }
}
```

### Beneficios:

1. ✅ **Transacciones** - Si algo falla, se revierte todo
2. ✅ **Logging** - Rastrear errores en producción
3. ✅ **JSON consistente** - Respuestas predecibles
4. ✅ **Códigos HTTP** - 201 created, 500 error, etc.
5. ✅ **Seguridad** - Validación automática

---

## 💡 Mejores Prácticas

### 1. Siempre usar Form Requests

```php
// ✅ CORRECTO
public function store(StoreProductoRequest $request)
{
    // Datos validados y normalizados
}

// ❌ INCORRECTO
public function store(Request $request)
{
    // Validar manualmente
    $request->validate([...]);
}
```

### 2. Usar Repositories en Controladores

```php
// ✅ CORRECTO
$producto = $this->productoRepository->getById($id);

// ❌ INCORRECTO
$producto = DB::table('productos')->find($id);
```

### 3. Cargar relaciones con With

```php
// ✅ CORRECTO - 1 query
$productos = Producto::with(['categoria', 'proveedor'])->get();

// ❌ INCORRECTO - N+1 queries
$productos = Producto::all();
foreach ($productos as $p) {
    echo $p->categoria->ca_nombre; // Query extra por cada producto
}
```

### 4. Usar Scopes para queries reutilizables

```php
// ✅ CORRECTO
$activos = Producto::activos()->conStock()->get();

// ❌ INCORRECTO
$activos = Producto::where('prod_estado', 'ACTIVO')
                    ->where('prod_cantidad', '>', 0)
                    ->get();
```

### 5. Transacciones en operaciones críticas

```php
// ✅ CORRECTO
try {
    DB::beginTransaction();
    
    // Múltiples operaciones
    $producto->update($data);
    $inventario->restar($cantidad);
    
    DB::commit();
} catch (Exception $e) {
    DB::rollBack();
    throw $e;
}

// ❌ INCORRECTO - Sin transacción
$producto->update($data);
$inventario->restar($cantidad); // Si falla aquí, producto ya cambió
```

### 6. Loguear operaciones críticas

```php
// ✅ CORRECTO
Log::error('Error al crear producto: ' . $e->getMessage(), [
    'usuario' => auth()->id(),
    'datos' => $request->validated(),
    'timestamp' => now()
]);

// ❌ INCORRECTO
// No loguear nada
```

### 7. Respuestas JSON consistentes

```php
// ✅ CORRECTO
return response()->json([
    'success' => true,
    'message' => 'Producto creado exitosamente.',
    'data' => $producto
], 201);

// ❌ INCORRECTO
echo json_encode(['ok' => true]);
return $producto;
```

---

## 🔄 Migración Gradual

### Fase 1 (Actual) ✅
- [x] Modelos Eloquent mejorados
- [x] Form Requests creados
- [x] Repositories refactorizados
- [x] Controlador ProductoControllerMejorado

### Fase 2 (Próxima)
- [ ] Más controladores mejorados
- [ ] Services Layer
- [ ] Tests automatizados
- [ ] API Documentation

### Cómo migrar un controlador antiguo:

1. **Crear nuevo controlador** con sufijo `Mejorado`
2. **Actualizar rutas** para usar el nuevo controlador
3. **Mantener controlador viejo** como fallback
4. **Probar bien** antes de eliminar el viejo
5. **Documentar cambios**

---

## 📞 Preguntas Frecuentes

### P: ¿Qué pasa si cambio de base de datos?
**R:** Con Repositories, solo cambias una clase. Los controladores no se ven afectados.

### P: ¿Cómo agrego un nuevo scope?
**R:**
```php
// En el modelo
public function scopeNuevo($query, $parametro)
{
    return $query->where('campo', $parametro);
}

// En el controlador
$productos = Producto::nuevo($valor)->get();
```

### P: ¿Cómo creo un Form Request personalizado?
**R:**
```php
php artisan make:request MiNuevoRequest

// Luego editar app/Http/Requests/MiNuevoRequest.php
```

### P: ¿Necesito cambiar toda la aplicación de golpe?
**R:** No. Puedes migrar gradualmente. Los nuevos controladores pueden coexistir con los antiguos.

---

## 🚀 Próximos Pasos

1. Leer [MEJORAS_IMPLEMENTADAS.md](MEJORAS_IMPLEMENTADAS.md)
2. Revisar archivos de ejemplos en `app/Http/Controllers/ProductoControllerMejorado.php`
3. Aplicar patrones a otros controladores
4. Escribir tests para nuevos código
5. Actualizar documentación

---

**Documento actualizado**: 2026-01-15  
**Versión**: 1.0
