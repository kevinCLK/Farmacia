# Configuración API + PostgreSQL

## 📋 Descripción

Tu proyecto VitalFarma ha sido refactorizado para usar una **arquitectura moderna con API REST** como intermediaria entre Laravel y PostgreSQL.

### Antes (Arquitectura vieja)
```
Laravel → MySQL (conexión directa)
```

### Ahora (Arquitectura nueva)
```
Laravel → API REST (HTTP) → PostgreSQL
```

## 🎯 Ventajas

✅ **Desacoplamiento**: Laravel no depende directamente de la BD
✅ **Microservicios**: La API puede ser un servicio independiente
✅ **Escalabilidad**: Fácil de escalar horizontalmente
✅ **Testing**: Más fácil hacer mock de la API
✅ **Seguridad**: Capa de validación adicional
✅ **PostgreSQL**: Base de datos más robusta que MySQL

## 🚀 Componentes Nuevos Creados

### 1. **ApiClient** (`app/Services/ApiClient.php`)
Cliente HTTP reutilizable que maneja:
- Requests GET, POST, PUT, DELETE, PATCH
- Reintentos automáticos
- Timeout configurable
- Headers por defecto

### 2. **Repositories** (`app/Repositories/`)
- `BaseApiRepository.php` - Clase base con métodos CRUD
- `ClienteRepository.php` - CRUD para clientes
- `ProductoRepository.php` - CRUD para productos
- `CategoriaRepository.php` - CRUD para categorías
- `PresentacionRepository.php` - CRUD para presentaciones
- `LaboratorioRepository.php` - CRUD para laboratorios
- `ProveedorRepository.php` - CRUD para proveedores
- `CompraRepository.php` - CRUD para compras

### 3. **RepositoryServiceProvider** (`app/Providers/RepositoryServiceProvider.php`)
Inyección de dependencias - registra todos los repositories

### 4. **Configuración** (`config/services.php`)
```php
'api' => [
    'base_url' => env('API_BASE_URL', 'http://localhost:3000/api'),
    'timeout' => env('API_TIMEOUT', 30),
    'retry_attempts' => env('API_RETRY_ATTEMPTS', 3),
]
```

### 5. **Variables de Entorno** (`.env`)
```
API_BASE_URL=http://localhost:3000/api
API_TIMEOUT=30
API_RETRY_ATTEMPTS=3
DB_CONNECTION=postgres
DB_HOST=localhost
DB_PORT=5432
DB_DATABASE=vitalfarma
DB_USERNAME=postgres
DB_PASSWORD=postgres
```

## 📦 Cómo Usar

### En un Controller

**Antes (con DB directo):**
```php
public function listaCliente(){
    $cliente = DB::table("clientes")->where('cli_estado','!=','ELIMINADO')->get();
    return view('listaCliente.listaCliente_index', compact('cliente'));
}
```

**Ahora (con API):**
```php
class ClienteController extends Controller
{
    protected ClienteRepository $clienteRepository;

    public function __construct(ClienteRepository $clienteRepository)
    {
        $this->clienteRepository = $clienteRepository;
    }

    public function listaCliente()
    {
        try {
            $cliente = $this->clienteRepository->getAll(['estado' => 'ACTIVO']);
            return view('listaCliente.listaCliente_index', compact('cliente'));
        } catch (\Exception $e) {
            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }
}
```

### Métodos Disponibles en Repository

```php
// Obtener todos
$items = $repository->getAll(['filtros']);

// Obtener por ID
$item = $repository->getById($id);

// Crear
$item = $repository->create($data);

// Actualizar
$item = $repository->update($id, $data);

// Eliminar
$repository->delete($id);

// Buscar con criterios
$items = $repository->search(['criterios']);

// Cambiar estado
$repository->updateStatus($id, 'ACTIVO');
```

## 🔌 Endpoints Esperados en tu API

La API en `http://localhost:3000/api` debe tener estos endpoints:

```
GET    /api/clientes               - Listar clientes
POST   /api/clientes               - Crear cliente
GET    /api/clientes/:id           - Obtener cliente
PUT    /api/clientes/:id           - Actualizar cliente
DELETE /api/clientes/:id           - Eliminar cliente

GET    /api/productos              - Listar productos
POST   /api/productos              - Crear producto
GET    /api/productos/:id          - Obtener producto
PUT    /api/productos/:id          - Actualizar producto
DELETE /api/productos/:id          - Eliminar producto

GET    /api/categorias             - Listar categorías
POST   /api/categorias             - Crear categoría
GET    /api/categorias/:id         - Obtener categoría
PUT    /api/categorias/:id         - Actualizar categoría
DELETE /api/categorias/:id         - Eliminar categoría

GET    /api/presentaciones         - Listar presentaciones
POST   /api/presentaciones         - Crear presentación
GET    /api/presentaciones/:id     - Obtener presentación
PUT    /api/presentaciones/:id     - Actualizar presentación
DELETE /api/presentaciones/:id     - Eliminar presentación

GET    /api/laboratorios           - Listar laboratorios
POST   /api/laboratorios           - Crear laboratorio
GET    /api/laboratorios/:id       - Obtener laboratorio
PUT    /api/laboratorios/:id       - Actualizar laboratorio
DELETE /api/laboratorios/:id       - Eliminar laboratorio

GET    /api/proveedores            - Listar proveedores
POST   /api/proveedores            - Crear proveedor
GET    /api/proveedores/:id        - Obtener proveedor
PUT    /api/proveedores/:id        - Actualizar proveedor
DELETE /api/proveedores/:id        - Eliminar proveedor

GET    /api/compras                - Listar compras
POST   /api/compras                - Crear compra
GET    /api/compras/:id            - Obtener compra
PUT    /api/compras/:id            - Actualizar compra
DELETE /api/compras/:id            - Eliminar compra
```

## 🗄️ PostgreSQL Setup

### 1. Instalar PostgreSQL
```bash
# Windows
# Descargar desde https://www.postgresql.org/download/windows/

# Luego crear BD
psql -U postgres
CREATE DATABASE vitalfarma;
\connect vitalfarma
```

### 2. Configurar Laravel (ya está hecho)
```
DB_CONNECTION=postgres
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=vitalfarma
DB_USERNAME=postgres
DB_PASSWORD=postgres
```

## 🔄 Próximos Pasos

1. **Crear API Backend** (Node.js/Express, Python/Flask, PHP/Lumen, etc.)
   - Implementar endpoints CRUD para cada entidad
   - Conectar a PostgreSQL
   - Agregar autenticación JWT

2. **Migrar Controllers Restantes**
   - `productoController.php`
   - `categoriaController.php`
   - `presentacionController.php`
   - `laboratorioController.php`
   - `proveedorController.php`
   - `ventaController.php`

3. **Actualizar Vistas**
   - Cambiar llamadas AJAX para que apunten a la API

4. **Testing**
   - Tests unitarios para repositories
   - Tests de integración con la API

## 📝 Ejemplo: Crear Cliente desde Frontend

```javascript
// JavaScript/AJAX
fetch('/nuevoRegistroCliente', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    },
    body: JSON.stringify({
        ci: '12345678',
        expedido: 'LP',
        nombre: 'Juan Pérez',
        paterno: 'Pérez',
        materno: 'García',
        celular: '77123456'
    })
})
.then(res => res.json())
.then(data => {
    if (data.success) {
        alert('Cliente creado exitosamente');
    } else {
        alert('Error: ' + data.error);
    }
});
```

## 🔒 Notas de Seguridad

- Validar siempre en la API
- Usar HTTPS en producción
- Implementar autenticación JWT o similar
- Limitar rate limiting en la API
- Validar CORS adecuadamente

## ❓ Preguntas Frecuentes

**P: ¿Dónde monto la API?**
R: En un servidor separado (local o en la nube). Puede ser Node.js, Python, PHP, etc.

**P: ¿Qué pasa si la API cae?**
R: Los requests fallarán. Puedes agregar caché local o fallbacks.

**P: ¿Necesito cambiar las vistas?**
R: No, las vistas siguen igual. El cambio es transparente.

**P: ¿Es obligatorio usar PostgreSQL?**
R: No, puedes usar cualquier BD en el backend API.

---

✨ **¡Tu proyecto ahora es escalable y moderno!** ✨
