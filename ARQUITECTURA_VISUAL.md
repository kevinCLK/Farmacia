# 🏗️ Arquitectura Visual del Proyecto

## 📊 Arquitectura de Capas

```
╔════════════════════════════════════════════════════════════════════╗
║                     NAVEGADOR DEL USUARIO                         ║
║                    http://localhost:8000                          ║
╚════════════════════════════════════════════════════════════════════╝
                              ▲
                              │ (HTTP Request/Response)
                              ▼
╔════════════════════════════════════════════════════════════════════╗
║                    LARAVEL FRONTEND (Puerto 8000)                ║
├────────────────────────────────────────────────────────────────────┤
│                                                                    │
│  ┌──────────────────────────────────────────────────────────┐   │
│  │                    VIEWS (Blade)                          │   │
│  │  ├─ listaCliente_index.blade.php                         │   │
│  │  ├─ listaProducto_index.blade.php                        │   │
│  │  └─ ... (varias vistas)                                  │   │
│  └──────────────────────────────────────────────────────────┘   │
│                              ▲                                    │
│                              │ (Datos para renderizar)            │
│                              ▼                                    │
│  ┌──────────────────────────────────────────────────────────┐   │
│  │                 CONTROLLERS (Web)                         │   │
│  │  ├─ clienteController.php  ✅ MIGRADO                   │   │
│  │  ├─ productoController.php ⏳ POR MIGRAR                │   │
│  │  ├─ categoriaController.php ⏳ POR MIGRAR               │   │
│  │  ├─ loginController.php                                 │   │
│  │  └─ ... (más controllers)                               │   │
│  └──────────────────────────────────────────────────────────┘   │
│                              ▲                                    │
│                              │ (Llamadas de métodos)              │
│                              ▼                                    │
│  ┌──────────────────────────────────────────────────────────┐   │
│  │               REPOSITORIES (Inyección)                    │   │
│  │  ├─ ClienteRepository      ✅ LISTO                     │   │
│  │  ├─ ProductoRepository     ✅ LISTO                     │   │
│  │  ├─ CategoriaRepository    ✅ LISTO                     │   │
│  │  ├─ PresentacionRepository ✅ LISTO                     │   │
│  │  ├─ LaboratorioRepository  ✅ LISTO                     │   │
│  │  ├─ ProveedorRepository    ✅ LISTO                     │   │
│  │  └─ CompraRepository       ✅ LISTO                     │   │
│  └──────────────────────────────────────────────────────────┘   │
│                              ▲                                    │
│                              │ (CRUD methods)                     │
│                              ▼                                    │
│  ┌──────────────────────────────────────────────────────────┐   │
│  │                  API CLIENT SERVICE                       │   │
│  │  ┌────────────────────────────────────────────────────┐  │   │
│  │  │           app/Services/ApiClient.php              │  │   │
│  │  │  - GET, POST, PUT, DELETE, PATCH                 │  │   │
│  │  │  - Reintentos automáticos                         │  │   │
│  │  │  - Manejo de timeouts                             │  │   │
│  │  │  - Error handling                                 │  │   │
│  │  └────────────────────────────────────────────────────┘  │   │
│  └──────────────────────────────────────────────────────────┘   │
│                              ▲                                    │
│                              │ HTTP Requests                      │
│                              │ (JSON)                             │
│                              ▼                                    │
└════════════════════════════════════════════════════════════════════╝
                              
                              
╔════════════════════════════════════════════════════════════════════╗
║               BACKEND API REST (Puerto 3000)  ⏳ POR CREAR       ║
│  Tecnología: Node.js + Express (o Python Flask, PHP Lumen)       │
├────────────────────────────────────────────────────────────────────┤
│                                                                    │
│  ┌──────────────────────────────────────────────────────────┐   │
│  │                   API ROUTES                              │   │
│  │  ├─ GET    /api/clientes                                │   │
│  │  ├─ POST   /api/clientes                                │   │
│  │  ├─ PUT    /api/clientes/:id                            │   │
│  │  ├─ DELETE /api/clientes/:id                            │   │
│  │  │                                                        │   │
│  │  ├─ GET    /api/productos                               │   │
│  │  ├─ POST   /api/productos                               │   │
│  │  ├─ PUT    /api/productos/:id                           │   │
│  │  ├─ DELETE /api/productos/:id                           │   │
│  │  │                                                        │   │
│  │  └─ ... (más endpoints para categorías, etc.)          │   │
│  └──────────────────────────────────────────────────────────┘   │
│                              ▲                                    │
│                              │ (Validación y lógica)              │
│                              ▼                                    │
│  ┌──────────────────────────────────────────────────────────┐   │
│  │            CONTROLLERS / BUSINESS LOGIC                   │   │
│  │  ├─ ClienteController                                   │   │
│  │  ├─ ProductoController                                  │   │
│  │  ├─ CategoriaController                                 │   │
│  │  └─ ... (más controllers)                               │   │
│  └──────────────────────────────────────────────────────────┘   │
│                              ▲                                    │
│                              │ (Queries SQL)                      │
│                              ▼                                    │
│  ┌──────────────────────────────────────────────────────────┐   │
│  │         DATABASE CONNECTION LAYER                         │   │
│  │  (node-postgres / pg / SQLAlchemy)                       │   │
│  └──────────────────────────────────────────────────────────┘   │
│                              ▲                                    │
│                              │ SQL                                │
│                              ▼                                    │
└════════════════════════════════════════════════════════════════════╝
                              
                              
╔════════════════════════════════════════════════════════════════════╗
║                  PostgreSQL DATABASE (Puerto 5432)                ║
│  Hostname: localhost                                              │
│  Database: vitalfarma                                            │
│  Usuario: postgres                                               │
├────────────────────────────────────────────────────────────────────┤
│                                                                    │
│  TABLAS:                                                         │
│  ├─ clientes          (Clientes de la farmacia)                 │
│  ├─ productos         (Medicamentos/Productos)                  │
│  ├─ categorias        (Clasificación de productos)              │
│  ├─ presentaciones    (Formas farmacéuticas)                    │
│  ├─ laboratorios      (Fabricantes)                             │
│  ├─ proveedores       (Distribuidores)                          │
│  ├─ compras           (Transacciones/Ventas)                    │
│  └─ users             (Usuarios del sistema)                    │
│                                                                    │
└════════════════════════════════════════════════════════════════════╝
```

---

## 🔄 Flujo de Datos - Ejemplo: Listar Clientes

```
1. USUARIO
   └─ Hace click en "Listar Clientes"
   
2. NAVEGADOR
   └─ GET http://localhost:8000/listaCliente
   
3. LARAVEL ROUTER
   └─ web.php → Route::get('/listaCliente', [clienteController::class, 'listaCliente'])
   
4. CONTROLLER
   ├─ clienteController::listaCliente()
   └─ $this->clienteRepository->getAll(['estado' => 'ACTIVO'])
   
5. REPOSITORY
   ├─ ClienteRepository::getAll()
   └─ $this->client->get('clientes', ['estado' => 'ACTIVO'])
   
6. API CLIENT
   ├─ ApiClient::get()
   └─ Http::get('http://localhost:3000/api/clientes?estado=ACTIVO')
   
7. NETWORK
   └─ HTTP GET http://localhost:3000/api/clientes?estado=ACTIVO
   
8. BACKEND API (Express)
   ├─ router.get('/clientes', handler)
   └─ SELECT * FROM clientes WHERE cli_estado = 'ACTIVO'
   
9. DATABASE (PostgreSQL)
   ├─ Ejecuta query SQL
   └─ Retorna JSON: [{ id: 1, nombre: "Juan", ... }, ...]
   
10. BACKEND API RESPONSE
    └─ HTTP 200 OK
       {
         "data": [
           { "id": 1, "nombre": "Juan", "celular": 77123456 },
           { "id": 2, "nombre": "María", "celular": 77654321 }
         ]
       }
   
11. API CLIENT
    └─ Procesa respuesta → array
    
12. REPOSITORY
    └─ collect($data) → Collection Laravel
    
13. CONTROLLER
    └─ return view('listaCliente.listaCliente_index', compact('cliente'))
    
14. VIEW (Blade)
    └─ Renderiza HTML con clientes
    
15. NAVEGADOR
    └─ Muestra tabla con clientes al usuario
```

---

## 📦 Estructura de Carpetas Actual

```
VitalFarma/
├─ app/
│  ├─ Services/
│  │  └─ ApiClient.php ✅
│  ├─ Repositories/
│  │  ├─ BaseApiRepository.php ✅
│  │  ├─ ClienteRepository.php ✅
│  │  ├─ ProductoRepository.php ✅
│  │  ├─ CategoriaRepository.php ✅
│  │  ├─ PresentacionRepository.php ✅
│  │  ├─ LaboratorioRepository.php ✅
│  │  ├─ ProveedorRepository.php ✅
│  │  └─ CompraRepository.php ✅
│  ├─ Helpers/
│  │  └─ RepositoryFactory.php ✅
│  ├─ Providers/
│  │  └─ RepositoryServiceProvider.php ✅
│  ├─ Http/
│  │  └─ Controllers/
│  │     ├─ clienteController.php ✅ MIGRADO
│  │     ├─ productoController.php ⏳ POR MIGRAR
│  │     ├─ productoControllerNew.php ✅ EJEMPLO
│  │     └─ ... (otros controllers)
│  └─ Models/
│     ├─ Cliente.php
│     ├─ Producto.php
│     └─ ...
├─ config/
│  ├─ app.php ✅ ACTUALIZADO
│  └─ services.php ✅ ACTUALIZADO
├─ .env ✅ CREADO
├─ API_POSTGRE_SETUP.md ✅
├─ API_NODEJS_EXAMPLE.md ✅
├─ CAMBIOS_REALIZADOS.md ✅
├─ CHECKLIST_IMPLEMENTACION.md ✅
└─ ...
```

---

## 🔌 Endpoints de la API (Que debes crear)

```
┌─────────────────────────────────────────────────────────────┐
│              ENDPOINTS PARA IMPLEMENTAR                    │
├─────────────────────────────────────────────────────────────┤

CLIENTES:
  GET    /api/clientes                  - Listar todos
  GET    /api/clientes/:id              - Obtener uno
  POST   /api/clientes                  - Crear
  PUT    /api/clientes/:id              - Actualizar
  DELETE /api/clientes/:id              - Eliminar

PRODUCTOS:
  GET    /api/productos                 - Listar todos
  GET    /api/productos/:id             - Obtener uno
  POST   /api/productos                 - Crear
  PUT    /api/productos/:id             - Actualizar
  DELETE /api/productos/:id             - Eliminar

CATEGORÍAS:
  GET    /api/categorias                - Listar todos
  GET    /api/categorias/:id            - Obtener uno
  POST   /api/categorias                - Crear
  PUT    /api/categorias/:id            - Actualizar
  DELETE /api/categorias/:id            - Eliminar

PRESENTACIONES:
  GET    /api/presentaciones            - Listar todos
  GET    /api/presentaciones/:id        - Obtener uno
  POST   /api/presentaciones            - Crear
  PUT    /api/presentaciones/:id        - Actualizar
  DELETE /api/presentaciones/:id        - Eliminar

LABORATORIOS:
  GET    /api/laboratorios              - Listar todos
  GET    /api/laboratorios/:id          - Obtener uno
  POST   /api/laboratorios              - Crear
  PUT    /api/laboratorios/:id          - Actualizar
  DELETE /api/laboratorios/:id          - Eliminar

PROVEEDORES:
  GET    /api/proveedores               - Listar todos
  GET    /api/proveedores/:id           - Obtener uno
  POST   /api/proveedores               - Crear
  PUT    /api/proveedores/:id           - Actualizar
  DELETE /api/proveedores/:id           - Eliminar

COMPRAS:
  GET    /api/compras                   - Listar todos
  GET    /api/compras/:id               - Obtener uno
  POST   /api/compras                   - Crear
  PUT    /api/compras/:id               - Actualizar
  DELETE /api/compras/:id               - Eliminar

└─────────────────────────────────────────────────────────────┘
```

---

## 🎯 Status de Implementación

| Componente | Estado | % |
|-----------|--------|---|
| ApiClient | ✅ Listo | 100% |
| Repositories Base | ✅ Listo | 100% |
| Repositories Específicos | ✅ Listo | 100% |
| ServiceProvider | ✅ Listo | 100% |
| Configuración Laravel | ✅ Listo | 100% |
| clienteController | ✅ Migrado | 100% |
| Documentación | ✅ Completa | 100% |
| **Backend API** | ⏳ **POR CREAR** | **0%** |
| PostgreSQL Remoto | ⏳ POR CONFIGURAR | 0% |
| Testing | ⏳ POR HACER | 0% |
| Autenticación JWT | ⏳ POR IMPLEMENTAR | 0% |
| Deployment | ⏳ POR HACER | 0% |

---

## 💻 Comandos para Comenzar

### 1. Verificar Laravel está configurado
```bash
cd C:\Users\kvnzl\OneDrive\Escritorio\VitalFarma
php artisan serve
# Debería mostrar: "Server running on http://127.0.0.1:8000"
```

### 2. Crear proyecto Backend API
```bash
cd C:\Users\kvnzl\OneDrive\Escritorio
mkdir VitalFarma-API
cd VitalFarma-API
npm init -y
npm install express pg dotenv cors
npm install --save-dev nodemon
```

### 3. Crear server.js
```bash
# Ver API_NODEJS_EXAMPLE.md para código completo
```

### 4. Iniciar API
```bash
npm run dev
# Debería mostrar: "🚀 API ejecutándose en http://localhost:3000"
```

### 5. Verificar conexión
```bash
# En otra terminal:
curl http://localhost:3000/api/health
# Respuesta: {"status":"API está funcionando"}
```

---

**Última actualización: 14 Enero 2026**
