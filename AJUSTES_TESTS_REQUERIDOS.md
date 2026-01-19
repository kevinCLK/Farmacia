# 🔧 AJUSTES NECESARIOS PARA TESTS - FASE 3

**Fecha**: 15 de Enero de 2026

---

## 📋 PROBLEMAS IDENTIFICADOS

### 1. Nombres de Columnas no coinciden
- Tests esperan: `nombre`, `precio_compra`, `precio_venta`, `cantidad`
- BD tiene: `prod_nombre`, `prod_precio_compra`, `prod_precio_venta`, `prod_cantidad`
- Foreign Keys: `idcategoria`, `idpresentacione`, `idproveedore`

### 2. Factories usando nombres incorrectos
- `PresentacionFactory` debe ser `PresentacioneFactory` (con "e" al final)
- Columnas en factories no coinciden con modelo

### 3. Tests necesitan usar nombres correctos de BD
- Actualizar ProductoTest para usar campo `prod_nombre` etc.
- Actualizar ClienteTest para usar prefijos de BD
- Actualizar VentaTest para usar prefijos de BD

### 4. Nombres de columnas en Categoría
- Modelo espera: `cat_nombre`, `cat_descripcion`
- Factory está usando: `cat_nombre`, `cat_descripcion` ✓

---

## ✅ SOLUCIONES

### A. Crear PresentacioneFactory (con "e")
✓ Ya creado como PresentacionFactory - necesita renombrase a PresentacioneFactory

### B. Actualizar ProductoFactory
- Usar `prod_nombre`, `prod_precio_compra`, `prod_precio_venta`, `prod_cantidad`
- Usar `idcategoria`, `idpresentacione`, `idproveedore`

### C. Actualizar Tests para usar nombres de BD
- ProductoTest: cambiar 'nombre' a 'prod_nombre'
- ProductoTest: cambiar 'precio_compra' a 'prod_precio_compra'
- ProductoTest: cambiar 'precio_venta' a 'prod_precio_venta'
- ProductoTest: cambiar 'cantidad' a 'prod_cantidad'

### D. Verificar ClienteFactory vs modelo
- Revisar nombres de columnas en Cliente
- Actualizar factory si es necesario

---

## 🎯 PRÓXIMAS ACCIONES

1. ✓ Crear todas las factories (DONE)
2. [ ] Renombrar PresentacionFactory a PresentacioneFactory
3. [ ] Actualizar ProductoFactory con nombres de BD correctos
4. [ ] Actualizar ClienteFactory con nombres de BD correctos
5. [ ] Actualizar CompraFactory con nombres de BD correctos
6. [ ] Actualizar tests para usar nombres de BD
7. [ ] Ejecutar tests nuevamente

---

**Estado**: Prioridad Alta - Bloquea suite de tests
