# ✅ Checklist de Implementación: API + PostgreSQL

## 📋 Checklist

### 🟢 Ya Completado en Laravel

- [x] `ApiClient.php` - Cliente HTTP reutilizable
- [x] `BaseApiRepository.php` - Clase base para repositories
- [x] Todos los repositories (Cliente, Producto, etc.)
- [x] `RepositoryServiceProvider.php` - Inyección de dependencias
- [x] `RepositoryFactory.php` - Helper para acceso fácil
- [x] `.env` - Configurado para API + PostgreSQL
- [x] `config/services.php` - Actualizado
- [x] `config/app.php` - Registro de provider
- [x] `clienteController.php` - Refactorizado con repositories
- [x] `productoControllerNew.php` - Ejemplo de refactorización
- [x] Documentación completa

---

## 🔴 Por Completar

### Fase 1: Configurar PostgreSQL Localmente

- [ ] **Descargar PostgreSQL**
  - Ir a https://www.postgresql.org/download/windows/
  - Instalar versión 14+

- [ ] **Crear Base de Datos**
  ```sql
  -- Conectar como superuser
  psql -U postgres
  
  -- Crear BD
  CREATE DATABASE vitalfarma;
  
  -- Verificar
  \l
  ```

- [ ] **Verificar conexión desde Laravel**
  ```bash
  php artisan tinker
  DB::connection()->getPdo()
  ```

---

### Fase 2: Crear Backend API

**Opción A: Node.js + Express (Recomendado)**

- [ ] Crear carpeta `vitalfarma-api`
  ```bash
  mkdir vitalfarma-api
  cd vitalfarma-api
  npm init -y
  ```

- [ ] Instalar dependencias
  ```bash
  npm install express pg dotenv cors
  npm install --save-dev nodemon
  ```

- [ ] Crear estructura de carpetas
  ```
  vitalfarma-api/
  ├── server.js
  ├── .env
  ├── routes/
  │   ├── clientes.js
  │   ├── productos.js
  │   ├── categorias.js
  │   ├── presentaciones.js
  │   ├── laboratorios.js
  │   ├── proveedores.js
  │   └── compras.js
  └── db/
      └── connection.js
  ```

- [ ] Implementar `server.js` (ver `API_NODEJS_EXAMPLE.md`)

- [ ] Implementar `db/connection.js`

- [ ] Implementar rutas (`routes/clientes.js`, etc.)

- [ ] Probar con Postman
  ```
  GET http://localhost:3000/api/health
  ```

**Opción B: Python + Flask**

- [ ] Crear proyecto Flask
- [ ] Conectar a PostgreSQL con SQLAlchemy
- [ ] Implementar endpoints CRUD

**Opción C: PHP + Lumen**

- [ ] Crear proyecto Lumen
- [ ] Configurar PostgreSQL
- [ ] Implementar endpoints

---

### Fase 3: Implementar Endpoints API

Para cada entidad, implementar:

#### Clientes
- [ ] `GET /api/clientes` - Listar
- [ ] `GET /api/clientes/:id` - Obtener
- [ ] `POST /api/clientes` - Crear
- [ ] `PUT /api/clientes/:id` - Actualizar
- [ ] `DELETE /api/clientes/:id` - Eliminar

#### Productos
- [ ] `GET /api/productos` - Listar
- [ ] `GET /api/productos/:id` - Obtener
- [ ] `POST /api/productos` - Crear
- [ ] `PUT /api/productos/:id` - Actualizar
- [ ] `DELETE /api/productos/:id` - Eliminar

#### Categorías
- [ ] `GET /api/categorias` - Listar
- [ ] `GET /api/categorias/:id` - Obtener
- [ ] `POST /api/categorias` - Crear
- [ ] `PUT /api/categorias/:id` - Actualizar
- [ ] `DELETE /api/categorias/:id` - Eliminar

#### Presentaciones
- [ ] `GET /api/presentaciones` - Listar
- [ ] `GET /api/presentaciones/:id` - Obtener
- [ ] `POST /api/presentaciones` - Crear
- [ ] `PUT /api/presentaciones/:id` - Actualizar
- [ ] `DELETE /api/presentaciones/:id` - Eliminar

#### Laboratorios
- [ ] `GET /api/laboratorios` - Listar
- [ ] `GET /api/laboratorios/:id` - Obtener
- [ ] `POST /api/laboratorios` - Crear
- [ ] `PUT /api/laboratorios/:id` - Actualizar
- [ ] `DELETE /api/laboratorios/:id` - Eliminar

#### Proveedores
- [ ] `GET /api/proveedores` - Listar
- [ ] `GET /api/proveedores/:id` - Obtener
- [ ] `POST /api/proveedores` - Crear
- [ ] `PUT /api/proveedores/:id` - Actualizar
- [ ] `DELETE /api/proveedores/:id` - Eliminar

#### Compras
- [ ] `GET /api/compras` - Listar
- [ ] `GET /api/compras/:id` - Obtener
- [ ] `POST /api/compras` - Crear
- [ ] `PUT /api/compras/:id` - Actualizar
- [ ] `DELETE /api/compras/:id` - Eliminar

---

### Fase 4: Testing API

- [ ] Probar endpoints con Postman o Insomnia
  - [ ] Crear cliente
  - [ ] Obtener clientes
  - [ ] Actualizar cliente
  - [ ] Eliminar cliente

- [ ] Verificar respuestas JSON
- [ ] Verificar códigos HTTP
- [ ] Verificar manejo de errores

---

### Fase 5: Refactorizar Controllers Restantes

- [ ] `categoriaController.php` → usar `CategoriaRepository`
- [ ] `presentacionController.php` → usar `PresentacionRepository`
- [ ] `laboratorioController.php` → usar `LaboratorioRepository`
- [ ] `proveedorController.php` → usar `ProveedorRepository`
- [ ] `ventaController.php` → usar `CompraRepository`

Patrón a seguir (ver `clienteController.php`):
```php
1. Inyectar repository en constructor
2. Usar try-catch
3. Retornar JSON responses
4. Manejo de errores
```

---

### Fase 6: Testing Laravel

- [ ] Verificar que `clienteController` funcione con API
- [ ] Verificar que vistas se actualicen correctamente
- [ ] Verificar manejo de errores
- [ ] Verificar timeouts y reintentos

---

### Fase 7: Autenticación

- [ ] Implementar JWT en API
  ```javascript
  // En backend API
  const token = jwt.sign({ userId: user.id }, SECRET_KEY);
  ```

- [ ] Agregar middleware de autenticación en API
  ```javascript
  router.use(authenticateToken);
  ```

- [ ] Pasar token en headers desde Laravel
  ```php
  $response = $this->client->get('endpoint', 
      ['Authorization' => 'Bearer ' . $token]
  );
  ```

---

### Fase 8: Optimizaciones

- [ ] Agregar caché en repositories
- [ ] Implementar pagination
- [ ] Agregar logging
- [ ] Rate limiting en API
- [ ] Validación de CORS

---

### Fase 9: Deployment

#### Base de Datos PostgreSQL
- [ ] Hosting PostgreSQL (Vercel, Railway, Heroku, etc.)
- [ ] Backup automáticos
- [ ] Monitoreo

#### API Backend
- [ ] Deploy en servidor (Heroku, Railway, Render, DigitalOcean)
- [ ] Variables de entorno en producción
- [ ] SSL/HTTPS

#### Laravel
- [ ] Deploy en hosting PHP
- [ ] Configurar variables de entorno
- [ ] SSL/HTTPS

---

## 📊 Diagrama de Flujo

```
1. Usuario accede Laravel (Puerto 8000)
   ↓
2. Controller recibe request
   ↓
3. Repository llamada a ApiClient
   ↓
4. ApiClient envía HTTP request a Backend API (Puerto 3000)
   ↓
5. Backend API recibe request
   ↓
6. Backend valida y ejecuta en PostgreSQL
   ↓
7. Backend retorna JSON response
   ↓
8. Repository procesa response
   ↓
9. Controller retorna a View o JSON
   ↓
10. Usuario ve resultado en navegador
```

---

## 🧪 Testing Manual

### 1. Test Básico API

```bash
# Verificar API funcionando
curl http://localhost:3000/api/health

# Crear cliente
curl -X POST http://localhost:3000/api/clientes \
  -H "Content-Type: application/json" \
  -d '{"ci":"12345678","nombre":"Juan","paterno":"Pérez"}'

# Obtener clientes
curl http://localhost:3000/api/clientes

# Obtener cliente específico
curl http://localhost:3000/api/clientes/1
```

### 2. Test desde Laravel

```php
// php artisan tinker
use App\Repositories\ClienteRepository;
$repo = app(ClienteRepository::class);
$clientes = $repo->getAll();
dd($clientes);
```

---

## 🐛 Troubleshooting

### "API connection refused"
```
✓ Verificar que API está corriendo (npm run dev)
✓ Verificar puerto 3000 es accesible
✓ Verificar API_BASE_URL en .env
```

### "PostgreSQL connection failed"
```
✓ Verificar PostgreSQL está instalado
✓ Verificar credenciales en .env
✓ Verificar BD vitalfarma existe
```

### "Repository not found"
```
✓ Verificar RepositoryServiceProvider registrado en config/app.php
✓ Ejecutar: php artisan config:cache
✓ Ejecutar: composer dump-autoload
```

---

## 📞 Comandos Útiles

```bash
# Laravel
php artisan tinker                    # Consola interactiva
php artisan config:cache              # Cachear configuración
php artisan serve                     # Iniciar servidor

# Node.js
npm run dev                           # Iniciar API en modo desarrollo
npm start                             # Iniciar API en producción

# PostgreSQL
psql -U postgres                      # Conectar a PostgreSQL
\l                                    # Listar bases de datos
\d                                    # Listar tablas
\d tabla_name                         # Ver estructura de tabla
```

---

## 📚 Recursos

- [Laravel Documentation](https://laravel.com/docs)
- [Express.js Documentation](https://expressjs.com/)
- [PostgreSQL Documentation](https://www.postgresql.org/docs/)
- [Postman API Testing](https://www.postman.com/)
- [JWT Authentication](https://jwt.io/)

---

## ✅ Cuando hayas completado todo

1. Ambos servicios corriendo sin errores
2. Todos los endpoints funcionando en Postman
3. Laravel consumiendo correctamente la API
4. Vistas actualizándose correctamente
5. Manejo de errores funcionando
6. Deploy en producción completado

**¡FELICIDADES! 🎉 Tu proyecto está completamente moderno y escalable**

---

Última actualización: 14 de Enero, 2026
