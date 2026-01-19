# API Backend Ejemplo (Node.js + Express + PostgreSQL)

Este es un ejemplo de cómo crear la API que Laravel consumirá.

## 📦 Instalación

```bash
npm init -y
npm install express pg dotenv cors
npm install --save-dev nodemon
```

## 🗂️ Estructura de Carpetas

```
api-backend/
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
├── controllers/
│   └── (lógica de negocio)
├── middleware/
│   └── errorHandler.js
└── db/
    └── connection.js
```

## 📋 package.json

```json
{
  "name": "vitalfarma-api",
  "version": "1.0.0",
  "description": "Backend API para VitalFarma",
  "main": "server.js",
  "scripts": {
    "start": "node server.js",
    "dev": "nodemon server.js"
  },
  "dependencies": {
    "express": "^4.18.0",
    "pg": "^8.11.0",
    "dotenv": "^16.0.0",
    "cors": "^2.8.5"
  },
  "devDependencies": {
    "nodemon": "^3.0.1"
  }
}
```

## 🔧 .env

```
PORT=3000
DB_HOST=localhost
DB_PORT=5432
DB_USER=postgres
DB_PASSWORD=postgres
DB_NAME=vitalfarma

NODE_ENV=development
CORS_ORIGIN=http://localhost:8000
```

## 🚀 server.js

```javascript
const express = require('express');
const cors = require('cors');
require('dotenv').config();

const app = express();

// Middleware
app.use(cors({
    origin: process.env.CORS_ORIGIN || '*',
    credentials: true
}));
app.use(express.json());

// Routes
const clientesRoutes = require('./routes/clientes');
const productosRoutes = require('./routes/productos');
const categoriasRoutes = require('./routes/categorias');
const presentacionesRoutes = require('./routes/presentaciones');
const laboratoriosRoutes = require('./routes/laboratorios');
const proveedoresRoutes = require('./routes/proveedores');
const comprasRoutes = require('./routes/compras');

app.use('/api/clientes', clientesRoutes);
app.use('/api/productos', productosRoutes);
app.use('/api/categorias', categoriasRoutes);
app.use('/api/presentaciones', presentacionesRoutes);
app.use('/api/laboratorios', laboratoriosRoutes);
app.use('/api/proveedores', proveedoresRoutes);
app.use('/api/compras', comprasRoutes);

// Health check
app.get('/api/health', (req, res) => {
    res.json({ status: 'API está funcionando' });
});

// Error handling
app.use((err, req, res, next) => {
    console.error(err);
    res.status(500).json({ 
        error: 'Error interno del servidor',
        message: err.message 
    });
});

// 404
app.use((req, res) => {
    res.status(404).json({ error: 'Ruta no encontrada' });
});

const PORT = process.env.PORT || 3000;
app.listen(PORT, () => {
    console.log(`🚀 API ejecutándose en http://localhost:${PORT}`);
});
```

## 🔌 db/connection.js

```javascript
const { Pool } = require('pg');
require('dotenv').config();

const pool = new Pool({
    host: process.env.DB_HOST,
    port: process.env.DB_PORT,
    user: process.env.DB_USER,
    password: process.env.DB_PASSWORD,
    database: process.env.DB_NAME,
});

pool.on('error', (err) => {
    console.error('Error en pool de conexión:', err);
});

module.exports = pool;
```

## 📋 routes/clientes.js (Ejemplo)

```javascript
const express = require('express');
const pool = require('../db/connection');
const router = express.Router();

// GET /api/clientes
router.get('/', async (req, res) => {
    try {
        const result = await pool.query(
            'SELECT * FROM clientes WHERE cli_estado != $1 ORDER BY created_at DESC',
            ['ELIMINADO']
        );
        res.json({ data: result.rows });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// GET /api/clientes/:id
router.get('/:id', async (req, res) => {
    try {
        const { id } = req.params;
        const result = await pool.query(
            'SELECT * FROM clientes WHERE id = $1',
            [id]
        );
        
        if (result.rows.length === 0) {
            return res.status(404).json({ error: 'Cliente no encontrado' });
        }
        
        res.json(result.rows[0]);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// POST /api/clientes
router.post('/', async (req, res) => {
    try {
        const { ci, expedido, nombre, paterno, materno, celular, estado, fecha_reg } = req.body;
        
        const result = await pool.query(
            `INSERT INTO clientes (cli_ci, cli_expedido, cli_nombre, cli_paterno, cli_materno, cli_celular, cli_estado, cli_fecha_reg)
             VALUES ($1, $2, $3, $4, $5, $6, $7, $8)
             RETURNING *`,
            [ci, expedido, nombre, paterno, materno, celular, estado || 'ACTIVO', fecha_reg || new Date().toISOString().split('T')[0]]
        );
        
        res.status(201).json(result.rows[0]);
    } catch (error) {
        res.status(400).json({ error: error.message });
    }
});

// PUT /api/clientes/:id
router.put('/:id', async (req, res) => {
    try {
        const { id } = req.params;
        const { ci, expedido, nombre, paterno, materno, celular, estado } = req.body;
        
        const result = await pool.query(
            `UPDATE clientes 
             SET cli_ci = $1, cli_expedido = $2, cli_nombre = $3, cli_paterno = $4, cli_materno = $5, cli_celular = $6, cli_estado = $7
             WHERE id = $8
             RETURNING *`,
            [ci, expedido, nombre, paterno, materno, celular, estado, id]
        );
        
        if (result.rows.length === 0) {
            return res.status(404).json({ error: 'Cliente no encontrado' });
        }
        
        res.json(result.rows[0]);
    } catch (error) {
        res.status(400).json({ error: error.message });
    }
});

// DELETE /api/clientes/:id
router.delete('/:id', async (req, res) => {
    try {
        const { id } = req.params;
        
        const result = await pool.query(
            'UPDATE clientes SET cli_estado = $1 WHERE id = $2 RETURNING *',
            ['ELIMINADO', id]
        );
        
        if (result.rows.length === 0) {
            return res.status(404).json({ error: 'Cliente no encontrado' });
        }
        
        res.json({ message: 'Cliente eliminado', data: result.rows[0] });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

module.exports = router;
```

## 📊 Schema SQL PostgreSQL

```sql
-- Clientes
CREATE TABLE clientes (
    id SERIAL PRIMARY KEY,
    cli_ci VARCHAR(10),
    cli_expedido VARCHAR(10),
    cli_nombre VARCHAR(50),
    cli_paterno VARCHAR(50),
    cli_materno VARCHAR(50),
    cli_celular INTEGER,
    cli_estado ENUM('ACTIVO', 'INACTIVO', 'ELIMINADO') DEFAULT 'ACTIVO',
    cli_fecha_reg DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Categorías
CREATE TABLE categorias (
    id SERIAL PRIMARY KEY,
    ca_nombre VARCHAR(255),
    ca_estado ENUM('ACTIVO', 'INACTIVO', 'ELIMINADO') DEFAULT 'ACTIVO',
    ca_fecha_reg DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Presentaciones
CREATE TABLE presentaciones (
    id SERIAL PRIMARY KEY,
    pre_nombre VARCHAR(255),
    pre_estado ENUM('ACTIVO', 'INACTIVO', 'ELIMINADO') DEFAULT 'ACTIVO',
    pre_fecha_reg DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Laboratorios
CREATE TABLE laboratorios (
    id SERIAL PRIMARY KEY,
    la_nombre VARCHAR(255),
    la_estado ENUM('ACTIVO', 'INACTIVO', 'ELIMINADO') DEFAULT 'ACTIVO',
    la_fecha_reg DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Proveedores
CREATE TABLE proveedores (
    id SERIAL PRIMARY KEY,
    pro_nombre VARCHAR(100),
    pro_email VARCHAR(150) UNIQUE,
    pro_telefono VARCHAR(15),
    pro_direccion VARCHAR(255),
    pro_estado ENUM('ACTIVO', 'INACTIVO', 'ELIMINADO') DEFAULT 'ACTIVO',
    laboratorios_id INTEGER REFERENCES laboratorios(id),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Productos
CREATE TABLE productos (
    id SERIAL PRIMARY KEY,
    prod_nombre TEXT,
    prod_cantidad INTEGER,
    prod_precio_compra DECIMAL(10,2),
    prod_precio_venta DECIMAL(10,2),
    prod_estado ENUM('ACTIVO', 'INACTIVO', 'ELIMINADO') DEFAULT 'ACTIVO',
    prod_fecha_reg DATE,
    prod_fecha_vencimiento DATE,
    idcategoria INTEGER REFERENCES categorias(id),
    idpresentacione INTEGER REFERENCES presentaciones(id),
    idproveedore INTEGER REFERENCES proveedores(id),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Compras
CREATE TABLE compras (
    id SERIAL PRIMARY KEY,
    co_cantidad INTEGER,
    co_precio_total DECIMAL(10,2),
    fecha_hora TIMESTAMP,
    idcliente INTEGER REFERENCES clientes(id),
    idproductos INTEGER REFERENCES productos(id),
    idcategoria INTEGER REFERENCES categorias(id),
    idpresentacione INTEGER REFERENCES presentaciones(id),
    idproveedore INTEGER REFERENCES proveedores(id),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

## ▶️ Ejecutar

```bash
npm run dev
```

La API estará disponible en `http://localhost:3000/api`

---

✨ **Adapta este ejemplo según tus necesidades** ✨
