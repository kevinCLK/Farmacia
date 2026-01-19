<?php

namespace App\Services;

use App\Repositories\CompraRepository;
use App\Repositories\ClienteRepository;
use App\Repositories\ProductoRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * VentaService
 * 
 * Servicio para lógica de negocio de ventas (compras)
 * Contiene operaciones complejas como procesamiento de ventas,
 * generación de reportes y cálculos financieros
 */
class VentaService
{
    protected CompraRepository $compraRepository;
    protected ClienteRepository $clienteRepository;
    protected ProductoRepository $productoRepository;

    /**
     * Constructor con inyección de dependencias
     */
    public function __construct(
        CompraRepository $compraRepository,
        ClienteRepository $clienteRepository,
        ProductoRepository $productoRepository
    ) {
        $this->compraRepository = $compraRepository;
        $this->clienteRepository = $clienteRepository;
        $this->productoRepository = $productoRepository;
    }

    /**
     * Procesar una venta completa
     * 
     * @param int $idCliente ID del cliente
     * @param int $idProducto ID del producto
     * @param int $cantidad Cantidad a vender
     * @return object Venta creada
     */
    public function procesarVenta(int $idCliente, int $idProducto, int $cantidad)
    {
        try {
            DB::beginTransaction();

            // Validar cliente
            $cliente = $this->clienteRepository->getById($idCliente);
            if (!$cliente) {
                throw new \InvalidArgumentException('Cliente no encontrado');
            }

            // Validar producto
            $producto = $this->productoRepository->getById($idProducto);
            if (!$producto) {
                throw new \InvalidArgumentException('Producto no encontrado');
            }

            // Validar stock
            if ($producto->cantidad < $cantidad) {
                throw new \InvalidArgumentException(
                    'Stock insuficiente. Disponible: ' . $producto->cantidad
                );
            }

            // Validar cantidad
            if ($cantidad <= 0) {
                throw new \InvalidArgumentException('Cantidad debe ser mayor a 0');
            }

            // Calcular total
            $precioTotal = (float)$producto->precio_venta * (int)$cantidad;

            // Crear venta
            $data = [
                'idcliente' => $idCliente,
                'idproductos' => $idProducto,
                'co_cantidad' => $cantidad,
                'co_precio_total' => $precioTotal,
                'estado' => 'ACTIVO',
                'fecha_hora' => now()->toDateString()
            ];

            $venta = $this->compraRepository->create($data);

            // Descontar stock
            $this->productoRepository->descontarStock($idProducto, $cantidad);

            DB::commit();

            Log::info('Venta procesada exitosamente', [
                'venta_id' => $venta->id,
                'cliente_id' => $idCliente,
                'producto_id' => $idProducto,
                'cantidad' => $cantidad,
                'total' => $precioTotal
            ]);

            return $venta;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al procesar venta', [
                'cliente_id' => $idCliente,
                'producto_id' => $idProducto,
                'cantidad' => $cantidad,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Obtener resumen de ventas por período
     * 
     * @param string $fechaInicio Fecha inicial (Y-m-d)
     * @param string $fechaFin Fecha final (Y-m-d)
     * @return array Resumen de ventas
     */
    public function obtenerResumenPeriodo(string $fechaInicio, string $fechaFin)
    {
        try {
            $ventas = DB::table('compras')
                ->whereBetween('fecha_hora', [$fechaInicio, $fechaFin])
                ->where('estado', '!=', 'ELIMINADO')
                ->get();

            $totalVentas = count($ventas);
            $montoTotal = $ventas->sum('co_precio_total');
            $promedioPorVenta = $totalVentas > 0 ? $montoTotal / $totalVentas : 0;

            Log::info('Resumen de ventas generado', [
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'total_ventas' => $totalVentas,
                'monto_total' => $montoTotal
            ]);

            return [
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'total_ventas' => $totalVentas,
                'monto_total' => $montoTotal,
                'promedio_por_venta' => $promedioPorVenta,
                'ventas' => $ventas
            ];
        } catch (\Exception $e) {
            Log::error('Error al generar resumen de ventas', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Obtener información de ventas de un cliente
     * 
     * @param int $idCliente ID del cliente
     * @return array Información de ventas
     */
    public function obtenerVentasCliente(int $idCliente)
    {
        try {
            $cliente = $this->clienteRepository->getById($idCliente);
            if (!$cliente) {
                throw new \InvalidArgumentException('Cliente no encontrado');
            }

            $ventas = $this->compraRepository->getAll([
                'idcliente' => $idCliente,
                'estado' => '!ELIMINADO'
            ]);

            $totalGastado = 0;
            $totalVentas = count($ventas);

            foreach ($ventas as $venta) {
                $totalGastado += (float)$venta->co_precio_total;
            }

            Log::info('Ventas de cliente consultadas', [
                'cliente_id' => $idCliente,
                'total_ventas' => $totalVentas,
                'monto_total' => $totalGastado
            ]);

            return [
                'cliente_id' => $idCliente,
                'cliente_nombre' => $cliente->nombreCompleto,
                'total_ventas' => $totalVentas,
                'monto_total' => $totalGastado,
                'promedio_venta' => $totalVentas > 0 ? $totalGastado / $totalVentas : 0,
                'ventas' => $ventas
            ];
        } catch (\Exception $e) {
            Log::error('Error al obtener ventas de cliente', [
                'cliente_id' => $idCliente,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Obtener información de ventas de un producto
     * 
     * @param int $idProducto ID del producto
     * @return array Información de ventas
     */
    public function obtenerVentasProducto(int $idProducto)
    {
        try {
            $producto = $this->productoRepository->getById($idProducto);
            if (!$producto) {
                throw new \InvalidArgumentException('Producto no encontrado');
            }

            $ventas = $this->compraRepository->getAll([
                'idproductos' => $idProducto,
                'estado' => '!ELIMINADO'
            ]);

            $totalUnidadesVendidas = 0;
            $ingresoTotal = 0;
            $gananciaPotencial = 0;

            foreach ($ventas as $venta) {
                $totalUnidadesVendidas += (int)$venta->co_cantidad;
                $ingresoTotal += (float)$venta->co_precio_total;
                $gananciaPotencial += ((float)$venta->co_precio_total - ((int)$venta->co_cantidad * (float)$producto->precio_compra));
            }

            Log::info('Ventas de producto consultadas', [
                'producto_id' => $idProducto,
                'unidades_vendidas' => $totalUnidadesVendidas,
                'ingreso_total' => $ingresoTotal
            ]);

            return [
                'producto_id' => $idProducto,
                'producto_nombre' => $producto->nombre,
                'total_ventas' => count($ventas),
                'unidades_vendidas' => $totalUnidadesVendidas,
                'ingreso_total' => $ingresoTotal,
                'ganancia_potencial' => $gananciaPotencial,
                'promedio_precio_venta' => count($ventas) > 0 ? $ingresoTotal / $totalUnidadesVendidas : 0,
                'ventas' => $ventas
            ];
        } catch (\Exception $e) {
            Log::error('Error al obtener ventas de producto', [
                'producto_id' => $idProducto,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Obtener productos más vendidos
     * 
     * @param int $limite Número de productos a retornar
     * @return array Productos más vendidos
     */
    public function obtenerProductosMasVendidos(int $limite = 10)
    {
        try {
            $productosMasVendidos = DB::table('compras')
                ->selectRaw('idproductos, COUNT(*) as total_ventas, SUM(co_cantidad) as total_unidades, SUM(co_precio_total) as ingreso_total')
                ->where('estado', '!=', 'ELIMINADO')
                ->groupBy('idproductos')
                ->orderByDesc('total_ventas')
                ->limit($limite)
                ->get();

            Log::info('Productos más vendidos consultados', [
                'limite' => $limite,
                'resultados' => count($productosMasVendidos)
            ]);

            return $productosMasVendidos;
        } catch (\Exception $e) {
            Log::error('Error al obtener productos más vendidos', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Obtener clientes más activos
     * 
     * @param int $limite Número de clientes a retornar
     * @return array Clientes más activos
     */
    public function obtenerClientesMasActivos(int $limite = 10)
    {
        try {
            $clientesMasActivos = DB::table('compras')
                ->selectRaw('idcliente, COUNT(*) as total_compras, SUM(co_precio_total) as gasto_total')
                ->where('estado', '!=', 'ELIMINADO')
                ->groupBy('idcliente')
                ->orderByDesc('total_compras')
                ->limit($limite)
                ->get();

            Log::info('Clientes más activos consultados', [
                'limite' => $limite,
                'resultados' => count($clientesMasActivos)
            ]);

            return $clientesMasActivos;
        } catch (\Exception $e) {
            Log::error('Error al obtener clientes más activos', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Anular venta
     * 
     * @param int $idVenta ID de la venta
     * @return object Venta anulada
     */
    public function anularVenta(int $idVenta)
    {
        try {
            DB::beginTransaction();

            $venta = $this->compraRepository->getById($idVenta);
            if (!$venta) {
                throw new \InvalidArgumentException('Venta no encontrada');
            }

            // Restaurar stock del producto
            $this->productoRepository->incrementarStock(
                $venta->idproductos,
                $venta->co_cantidad
            );

            // Cambiar estado a ELIMINADO
            $this->compraRepository->updateStatus($idVenta, 'ELIMINADO');

            DB::commit();

            Log::info('Venta anulada', [
                'venta_id' => $idVenta,
                'cliente_id' => $venta->idcliente,
                'producto_id' => $venta->idproductos,
                'cantidad_restaurada' => $venta->co_cantidad
            ]);

            return $venta;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al anular venta', [
                'venta_id' => $idVenta,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}
