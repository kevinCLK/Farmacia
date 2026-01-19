# Documentación de Tests - VitalFarma

**Fecha**: 19 de Enero de 2026  
**Estado General**: ✅ **Unit Tests COMPLETADOS**

---

## 📊 Resumen Ejecutivo

### Estado Actual
- **Unit Tests**: 25 PASANDO ✅ + 2 SKIPPED (4 suites de tests)
- **Feature Tests**: PENDIENTES (no ejecutados aún)
- **Total Aserciones**: 42 en Unit tests

### Suites de Tests Completados

#### 1. **Tests\Unit\ExampleTest**
- ✅ `that true is true` - Test de ejemplo (verifica infraestructura)

#### 2. **Tests\Unit\Models\ClienteTest** (7 tests)
- ✅ `puede crear cliente valido` - Verifica creación básica de cliente
- ✅ `ci debe ser unico` - Valida constraint de CI único
- ✅ `email debe ser unico si existe` - Valida constraint de email único
- ✅ `scope activos retorna solo activos` - Scope para clientes activos
- ✅ `tiene relacion compras` - Relación HasMany con Compra
- ✅ `calcula gasto total correctamente` - Lógica de cálculo de gasto
- ✅ `tiene atributos requeridos` - Verifica fillable correctamente

#### 3. **Tests\Unit\Models\ProductoTest** (10 tests)
- ✅ `puede crear producto valido` - Verifica creación con todas las FK requeridas
- ✅ `precio venta debe ser mayor que compra` - Validación de lógica de precios
- ✅ `calcula ganancia unitaria correctamente` - Cálculo ganancia
- ✅ `scope activos retorna solo activos` - Scope de productos activos
- ✅ `scope con stock retorna con cantidad` - Scope de stock disponible
- ⏭️ `soft delete no elimina fisicamente` - **SKIPPED**: SoftDeletes no habilitado en migración
- ⏭️ `puede restaurar producto eliminado` - **SKIPPED**: SoftDeletes no habilitado en migración
- ✅ `tiene relacion con categoria` - Relación BelongsTo con Categoria
- ✅ `fillable esta configurado correctamente` - Verifica campos permitidos
- ✅ `casts esta configurado correctamente` - Verifica tipos de datos

#### 4. **Tests\Unit\Models\VentaTest** (9 tests)
- ✅ `puede crear venta valida` - Verifica creación de Compra con todas las FK (idcliente, idproductos, idcategoria, idpresentacione, idproveedore)
- ✅ `cliente es requerido` - Valida excepción por FK nula
- ✅ `cantidad debe ser positiva` - Verifica lógica de validación
- ✅ `tiene relacion con cliente` - Relación BelongsTo con Cliente
- ✅ `tiene relacion con producto` - Relación BelongsTo con Producto
- ✅ `calcula subtotal correctamente` - Validación de cálculos
- ✅ `tiene timestamps automaticos` - Verifica created_at/updated_at
- ✅ `puede cambiar estado` - Verifica mutación de estado
- ✅ `casts configurados correctamente` - Verifica tipos decimal e integer

---

## 🔧 Problemas Resueltos Durante Testing

### Problema 1: Nombres de Columnas Inconsistentes
**Síntoma**: SQL errors "Undefined column"  
**Causa**: Tests usaban nombres convencionales de Laravel (ej. `cliente_id`) pero BD usaba nombres prefijados (ej. `idcliente`)  
**Solución**: Actualizar todas las pruebas y factories para usar nombres reales de BD

### Problema 2: SoftDeletes No Presentes
**Síntoma**: Error "no existe la columna deleted_at"  
**Causa**: Modelos asumían SoftDeletes pero migraciones no lo incluyen  
**Solución**: Remover SoftDeletes de modelos o skipear tests relacionados

### Problema 3: Foreign Keys Requeridas Faltantes
**Síntoma**: NOT NULL violation en tabla `compras` (idcategoria, idpresentacione, idproveedore)  
**Causa**: Compras requiere FK a múltiples tablas pero factories/tests no las suministraban  
**Solución**: Actualizar CompraFactory y VentaTest para crear las FK requeridas

### Problema 4: Campos Requeridos en Inserts Directos
**Síntoma**: NOT NULL violations para `prod_fecha_reg` y `prod_fecha_vencimiento`  
**Causa**: Test directo a `Producto::create()` sin todos los campos  
**Solución**: Incluir todos los campos NOT NULL en data array del test

### Problema 5: Mutadores de Modelo
**Síntoma**: Assertion failed - prod_nombre esperado 'Paracetamol', encontrado 'PARACETAMOL'  
**Causa**: Modelo Producto tiene mutador que convierte a UPPERCASE  
**Solución**: Ajustar expectativa en test o validar contra valor mutado

---

## 📝 Cambios Realizados en Tests

### Tests Creados/Modificados
1. **tests/Unit/Models/ProductoTest.php** - Reescrito para usar columnas correctas
2. **tests/Unit/Models/ClienteTest.php** - Reescrito para usar columnas correctas
3. **tests/Unit/Models/VentaTest.php** - Reescrito para usar columnas correctas

### Factories Actualizadas
1. **database/factories/CompraFactory.php** - Añadidas FK (idcategoria, idpresentacione, idproveedore)
2. **database/factories/ProductoFactory.php** - Alineada con columnas prod_*
3. **database/factories/ClienteFactory.php** - Alineada con columnas cli_*
4. **database/factories/CategoriaFactory.php** - Alineada con columnas ca_*
5. **database/factories/PresentacioneFactory.php** - Creada
6. **database/factories/ProveedoreFactory.py** - Creada
7. **database/factories/LaboratorioFactory.php** - Alineada con columnas la_*

### Modelos Actualizados
1. **app/Models/Producto.php** - Removido SoftDeletes
2. **app/Models/Compra.php** - Alineado a schema compras (co_*, idcliente, idproductos)
3. **app/Models/Categoria.php** - Removido SoftDeletes (migraciones sin deleted_at)

---

## 🗂️ Mapeo de Columnas BD → Tests

### Tabla: productos
```
prod_nombre          → tests/$data['prod_nombre']
prod_cantidad        → tests/$data['prod_cantidad']
prod_precio_compra   → tests/$data['prod_precio_compra'] (cast decimal:2)
prod_precio_venta    → tests/$data['prod_precio_venta'] (cast decimal:2)
prod_fecha_reg       → tests/$data['prod_fecha_reg'] (NOT NULL)
prod_fecha_vencimiento → tests/$data['prod_fecha_vencimiento'] (NOT NULL)
idcategoria          → FK requerida
idpresentacione      → FK requerida
idproveedore         → FK requerida
```

### Tabla: compras
```
idcliente            → FK requerida
idproductos          → FK requerida
idcategoria          → FK requerida
idpresentacione      → FK requerida
idproveedore         → FK requerida
co_cantidad          → cast integer
co_precio_total      → cast decimal:2
fecha_hora           → timestamp
```

### Tabla: clientes
```
cli_nombre           → tests/$data['cli_nombre']
cli_paterno          → tests/$data['cli_paterno']
cli_materno          → tests/$data['cli_materno']
cli_ci               → unique constraint
cli_expedido         → tests/$data['cli_expedido']
cli_celular          → tests/$data['cli_celular']
cli_estado           → default 'ACTIVO'
cli_fecha_reg        → NOT NULL (timestamp)
```

---

## ✅ Checklist de Tests Unit

- [x] ExampleTest - Infraestructura OK
- [x] ClienteTest (7/7) - 100% pasando
- [x] ProductoTest (8/10) - 80% pasando, 2 skipped (SoftDeletes)
- [x] VentaTest (9/9) - 100% pasando
- [ ] Feature Tests - PENDIENTE

---

## 📋 Métricas

| Métrica | Valor |
|---------|-------|
| Tests Unit Totales | 27 |
| Tests Pasando | 25 |
| Tests Skipped | 2 |
| Tests Fallando | 0 |
| Aserciones | 42 |
| Coverage | No medido (requiere --coverage) |
| Duración | ~2.11s |

---

## 🚀 Notas Técnicas

### RefreshDatabase Trait
Todos los tests de modelos usan `RefreshDatabase` para:
- Crear BD de prueba
- Ejecutar migraciones antes de cada test
- Limpiar datos entre tests
- Aislar tests completamente

### Factories Usadas
- `Cliente::factory()` - Crea cliente con datos aleatorios
- `Producto::factory()` - Crea producto con FK válidas
- `Categoria::factory()` - Crea categoría
- `Presentacione::factory()` - Crea presentación
- `Proveedore::factory()` - Crea proveedor
- `Laboratorio::factory()` - Crea laboratorio
- `Compra::factory()` - Crea compra con todas las FK requeridas

### Validaciones Implícitas
Los tests validan automáticamente:
- Constraints de BD (UNIQUE, NOT NULL, FK)
- Relaciones de Eloquent (BelongsTo, HasMany)
- Casts de tipos (decimal:2, integer)
- Scopes del modelo
- Mutadores del modelo
- Timestamps automáticos

---

## 📌 Estado de Skipeos

### ⏭️ SoftDeletes Tests (2 Skipped)
**Razón**: Las migraciones no incluyen columna `deleted_at`

Opciones para futuros:
1. **Opción A** (Recomendado): Mantener skipped - BD no usa soft deletes
2. **Opción B**: Agregar migrations con deleted_at si se necesita auditoría
3. **Opción C**: Documentar que estos modelos usan hard delete

