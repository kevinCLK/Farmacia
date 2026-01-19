<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Codedge\Fpdf\Fpdf\Fpdf;

/**
 * ReporteService
 * 
 * Servicio para generación y gestión de reportes
 * Contiene lógica para crear reportes en diferentes formatos
 * (PDF, Excel, JSON) con estadísticas y análisis
 */
class ReporteService
{
    protected Fpdf $fpdf;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->fpdf = new Fpdf();
    }

    /**
     * Generar reporte de vendas por período
     * 
     * @param string $fechaInicio Fecha inicial (Y-m-d)
     * @param string $fechaFin Fecha final (Y-m-d)
     * @return array Datos del reporte
     */
    public function reporteVentasPeriodo(string $fechaInicio, string $fechaFin)
    {
        try {
            $ventas = DB::table('compras')
                ->selectRaw('
                    compras.*,
                    clientes.nombre as cliente_nombre,
                    clientes.paterno as cliente_paterno,
                    clientes.materno as cliente_materno,
                    productos.nombre as producto_nombre,
                    productos.precio_venta,
                    productos.precio_compra,
                    categorias.nombre as categoria_nombre
                ')
                ->leftJoin('clientes', 'compras.idcliente', '=', 'clientes.id')
                ->leftJoin('productos', 'compras.idproductos', '=', 'productos.id')
                ->leftJoin('categorias', 'productos.idcategoria', '=', 'categorias.id')
                ->whereBetween('compras.fecha_hora', [$fechaInicio, $fechaFin])
                ->where('compras.estado', '!=', 'ELIMINADO')
                ->get();

            // Calcular estadísticas
            $totalVentas = count($ventas);
            $montoTotal = (float)$ventas->sum('co_precio_total');
            $totalUnidades = (int)$ventas->sum('co_cantidad');
            $gananciaPotencial = 0;

            foreach ($ventas as $venta) {
                $ganancia = ((float)$venta->precio_venta - (float)$venta->precio_compra) * (int)$venta->co_cantidad;
                $gananciaPotencial += $ganancia;
            }

            Log::info('Reporte de ventas generado', [
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'total_ventas' => $totalVentas,
                'monto_total' => $montoTotal
            ]);

            return [
                'periodo' => [
                    'fecha_inicio' => $fechaInicio,
                    'fecha_fin' => $fechaFin
                ],
                'resumen' => [
                    'total_ventas' => $totalVentas,
                    'monto_total' => $montoTotal,
                    'total_unidades' => $totalUnidades,
                    'ganancia_potencial' => $gananciaPotencial,
                    'promedio_por_venta' => $totalVentas > 0 ? $montoTotal / $totalVentas : 0,
                    'ticket_promedio' => $totalVentas > 0 ? $totalUnidades / $totalVentas : 0
                ],
                'ventas' => $ventas
            ];
        } catch (\Exception $e) {
            Log::error('Error al generar reporte de ventas', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Generar reporte de inventario
     * 
     * @return array Datos del inventario
     */
    public function reporteInventario()
    {
        try {
            $productos = DB::table('productos')
                ->selectRaw('
                    productos.*,
                    categorias.nombre as categoria_nombre,
                    presentaciones.nombre as presentacion_nombre,
                    proveedores.nombre as proveedor_nombre
                ')
                ->leftJoin('categorias', 'productos.idcategoria', '=', 'categorias.id')
                ->leftJoin('presentaciones', 'productos.idpresentacione', '=', 'presentaciones.id')
                ->leftJoin('proveedores', 'productos.idproveedore', '=', 'proveedores.id')
                ->where('productos.estado', '!=', 'ELIMINADO')
                ->get();

            // Calcular estadísticas
            $totalProductos = count($productos);
            $valorInventario = 0;
            $valorVenta = 0;
            $productosConBajoStock = 0;
            $productosProximosAVencer = 0;

            $hoy = now()->toDateString();
            $fechaAlerta = now()->addDays(30)->toDateString();

            foreach ($productos as $producto) {
                $valorInventario += ((float)$producto->precio_compra * (int)$producto->cantidad);
                $valorVenta += ((float)$producto->precio_venta * (int)$producto->cantidad);

                if ((int)$producto->cantidad < 10) {
                    $productosConBajoStock++;
                }

                if ($producto->fecha_vencimiento && $producto->fecha_vencimiento < $fechaAlerta) {
                    $productosProximosAVencer++;
                }
            }

            Log::info('Reporte de inventario generado', [
                'total_productos' => $totalProductos,
                'valor_inventario' => $valorInventario
            ]);

            return [
                'resumen' => [
                    'total_productos' => $totalProductos,
                    'productos_activos' => count(array_filter($productos->toArray(), fn($p) => $p->estado === 'ACTIVO')),
                    'valor_inventario' => $valorInventario,
                    'valor_venta' => $valorVenta,
                    'ganancia_potencial' => $valorVenta - $valorInventario,
                    'productos_bajo_stock' => $productosConBajoStock,
                    'productos_proximos_vencer' => $productosProximosAVencer
                ],
                'productos' => $productos
            ];
        } catch (\Exception $e) {
            Log::error('Error al generar reporte de inventario', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Generar reporte de desempeño de categorías
     * 
     * @return array Datos del reporte
     */
    public function reporteCategorias()
    {
        try {
            $categorias = DB::table('categorias')
                ->selectRaw('
                    categorias.*,
                    COUNT(DISTINCT productos.id) as total_productos,
                    COUNT(DISTINCT compras.id) as total_ventas,
                    SUM(compras.co_precio_total) as ingreso_total,
                    SUM(compras.co_cantidad) as unidades_vendidas
                ')
                ->leftJoin('productos', 'categorias.id', '=', 'productos.idcategoria')
                ->leftJoin('compras', 'productos.id', '=', 'compras.idproductos')
                ->where('categorias.estado', '!=', 'ELIMINADO')
                ->groupBy('categorias.id')
                ->get();

            Log::info('Reporte de categorías generado', [
                'categorias_encontradas' => count($categorias)
            ]);

            return [
                'resumen' => [
                    'total_categorias' => count($categorias),
                    'total_productos' => $categorias->sum('total_productos'),
                    'total_ventas' => $categorias->sum('total_ventas'),
                    'ingreso_total' => $categorias->sum('ingreso_total')
                ],
                'categorias' => $categorias
            ];
        } catch (\Exception $e) {
            Log::error('Error al generar reporte de categorías', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Generar reporte de proveedores
     * 
     * @return array Datos del reporte
     */
    public function reporteProveedores()
    {
        try {
            $proveedores = DB::table('proveedores')
                ->selectRaw('
                    proveedores.*,
                    COUNT(DISTINCT productos.id) as total_productos,
                    COUNT(DISTINCT compras.id) as total_ventas,
                    SUM(compras.co_precio_total) as ingreso_total,
                    SUM(compras.co_cantidad) as unidades_vendidas
                ')
                ->leftJoin('productos', 'proveedores.id', '=', 'productos.idproveedore')
                ->leftJoin('compras', 'productos.id', '=', 'compras.idproductos')
                ->where('proveedores.estado', '!=', 'ELIMINADO')
                ->groupBy('proveedores.id')
                ->get();

            Log::info('Reporte de proveedores generado', [
                'proveedores_encontrados' => count($proveedores)
            ]);

            return [
                'resumen' => [
                    'total_proveedores' => count($proveedores),
                    'total_productos' => $proveedores->sum('total_productos'),
                    'total_ventas' => $proveedores->sum('total_ventas'),
                    'ingreso_total' => $proveedores->sum('ingreso_total')
                ],
                'proveedores' => $proveedores
            ];
        } catch (\Exception $e) {
            Log::error('Error al generar reporte de proveedores', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Generar reporte de clientes
     * 
     * @return array Datos del reporte
     */
    public function reporteClientes()
    {
        try {
            $clientes = DB::table('clientes')
                ->selectRaw('
                    clientes.*,
                    COUNT(DISTINCT compras.id) as total_compras,
                    SUM(compras.co_precio_total) as gasto_total,
                    SUM(compras.co_cantidad) as total_unidades,
                    MAX(compras.fecha_hora) as ultima_compra
                ')
                ->leftJoin('compras', 'clientes.id', '=', 'compras.idcliente')
                ->where('clientes.estado', '!=', 'ELIMINADO')
                ->groupBy('clientes.id')
                ->orderByDesc('gasto_total')
                ->get();

            Log::info('Reporte de clientes generado', [
                'clientes_encontrados' => count($clientes)
            ]);

            return [
                'resumen' => [
                    'total_clientes' => count($clientes),
                    'clientes_activos' => count(array_filter($clientes->toArray(), fn($c) => $c->estado === 'ACTIVO')),
                    'gasto_total' => $clientes->sum('gasto_total'),
                    'compras_total' => $clientes->sum('total_compras'),
                    'gasto_promedio' => count($clientes) > 0 ? $clientes->sum('gasto_total') / count($clientes) : 0
                ],
                'clientes' => $clientes
            ];
        } catch (\Exception $e) {
            Log::error('Error al generar reporte de clientes', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Generar reporte de alertas
     * 
     * @return array Datos de alertas
     */
    public function reporteAlertas()
    {
        try {
            // Productos con bajo stock
            $bajoStock = DB::table('productos')
                ->where('cantidad', '<', 10)
                ->where('estado', '!=', 'ELIMINADO')
                ->get();

            // Productos próximos a vencer (30 días)
            $proximosVencer = DB::table('productos')
                ->whereRaw('fecha_vencimiento < DATE_ADD(NOW(), INTERVAL 30 DAY)')
                ->where('fecha_vencimiento', '>', now()->toDateString())
                ->where('estado', '!=', 'ELIMINADO')
                ->get();

            // Productos vencidos
            $vencidos = DB::table('productos')
                ->where('fecha_vencimiento', '<', now()->toDateString())
                ->where('estado', '!=', 'ELIMINADO')
                ->get();

            // Clientes sin compras en 90 días
            $clientesInactivos = DB::table('clientes')
                ->selectRaw('clientes.*, MAX(compras.fecha_hora) as ultima_compra')
                ->leftJoin('compras', 'clientes.id', '=', 'compras.idcliente')
                ->where('clientes.estado', 'ACTIVO')
                ->groupBy('clientes.id')
                ->having(DB::raw('MAX(compras.fecha_hora)'), '<', now()->subDays(90)->toDateString())
                ->orHavingNull(DB::raw('MAX(compras.fecha_hora)'))
                ->get();

            Log::info('Reporte de alertas generado', [
                'bajo_stock' => count($bajoStock),
                'proximos_vencer' => count($proximosVencer),
                'vencidos' => count($vencidos),
                'clientes_inactivos' => count($clientesInactivos)
            ]);

            return [
                'resumen' => [
                    'productos_bajo_stock' => count($bajoStock),
                    'productos_proximos_vencer' => count($proximosVencer),
                    'productos_vencidos' => count($vencidos),
                    'clientes_inactivos' => count($clientesInactivos),
                    'total_alertas' => count($bajoStock) + count($proximosVencer) + count($vencidos) + count($clientesInactivos)
                ],
                'bajo_stock' => $bajoStock,
                'proximos_vencer' => $proximosVencer,
                'vencidos' => $vencidos,
                'clientes_inactivos' => $clientesInactivos
            ];
        } catch (\Exception $e) {
            Log::error('Error al generar reporte de alertas', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Obtener dashboard con KPIs principales
     * 
     * @return array KPIs del dashboard
     */
    public function obtenerDashboard()
    {
        try {
            // Ventas de hoy
            $hoy = now()->toDateString();
            $ventasHoy = DB::table('compras')
                ->where('fecha_hora', 'like', $hoy . '%')
                ->where('estado', '!=', 'ELIMINADO')
                ->selectRaw('COUNT(*) as total_ventas, SUM(co_precio_total) as monto_total')
                ->first();

            // Clientes activos
            $clientesActivos = DB::table('clientes')
                ->where('estado', 'ACTIVO')
                ->count();

            // Productos activos
            $productosActivos = DB::table('productos')
                ->where('estado', 'ACTIVO')
                ->count();

            // Valor total del inventario
            $valorInventario = DB::table('productos')
                ->selectRaw('SUM(cantidad * precio_compra) as valor_total')
                ->where('estado', '!=', 'ELIMINADO')
                ->first();

            Log::info('Dashboard generado', [
                'ventas_hoy' => $ventasHoy->total_ventas,
                'clientes_activos' => $clientesActivos,
                'productos_activos' => $productosActivos
            ]);

            return [
                'ventas_hoy' => [
                    'total_ventas' => $ventasHoy->total_ventas ?? 0,
                    'monto_total' => $ventasHoy->monto_total ?? 0
                ],
                'clientes_activos' => $clientesActivos,
                'productos_activos' => $productosActivos,
                'valor_inventario' => $valorInventario->valor_total ?? 0,
                'fecha_generacion' => now()
            ];
        } catch (\Exception $e) {
            Log::error('Error al generar dashboard', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}
