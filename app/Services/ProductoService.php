<?php

namespace App\Services;

use App\Repositories\ProductoRepository;
use App\Repositories\CategoriaRepository;
use App\Repositories\PresentacionRepository;
use App\Repositories\ProveedorRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * ProductoService
 * 
 * Servicio para lógica de negocio de productos
 * Contiene operaciones complejas y validaciones específicas del dominio
 */
class ProductoService
{
    protected ProductoRepository $productoRepository;
    protected CategoriaRepository $categoriaRepository;
    protected PresentacionRepository $presentacionRepository;
    protected ProveedorRepository $proveedorRepository;

    /**
     * Constructor con inyección de dependencias
     */
    public function __construct(
        ProductoRepository $productoRepository,
        CategoriaRepository $categoriaRepository,
        PresentacionRepository $presentacionRepository,
        ProveedorRepository $proveedorRepository
    ) {
        $this->productoRepository = $productoRepository;
        $this->categoriaRepository = $categoriaRepository;
        $this->presentacionRepository = $presentacionRepository;
        $this->proveedorRepository = $proveedorRepository;
    }

    /**
     * Crear producto con validaciones de negocio
     * 
     * @param array $data Datos del producto
     * @return object Producto creado
     */
    public function crearProducto(array $data)
    {
        try {
            DB::beginTransaction();

            // Validar que la categoría existe
            if (!$this->categoriaRepository->getById($data['idcategoria'])) {
                throw new \InvalidArgumentException('Categoría no encontrada');
            }

            // Validar que la presentación existe
            if (!$this->presentacionRepository->getById($data['idpresentacione'])) {
                throw new \InvalidArgumentException('Presentación no encontrada');
            }

            // Validar que el proveedor existe
            if (!$this->proveedorRepository->getById($data['idproveedore'])) {
                throw new \InvalidArgumentException('Proveedor no encontrado');
            }

            // Validar que precio de venta >= precio de compra
            if ((float)$data['precio_venta'] < (float)$data['precio_compra']) {
                throw new \InvalidArgumentException(
                    'Precio de venta no puede ser menor que precio de compra'
                );
            }

            // Calcular ganancia por unidad
            $data['ganancia_unitaria'] = (float)$data['precio_venta'] - (float)$data['precio_compra'];

            // Establecer estado y fecha
            $data['estado'] = $data['estado'] ?? 'ACTIVO';
            $data['fecha_reg'] = now()->toDateString();

            $producto = $this->productoRepository->create($data);

            DB::commit();

            Log::info('Producto creado en service', [
                'id' => $producto->id,
                'nombre' => $producto->nombre,
                'ganancia' => $data['ganancia_unitaria']
            ]);

            return $producto;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al crear producto en service', [
                'error' => $e->getMessage(),
                'datos' => array_diff_key($data, ['precio_compra' => '', 'precio_venta' => ''])
            ]);
            throw $e;
        }
    }

    /**
     * Actualizar producto con validaciones
     * 
     * @param int $id ID del producto
     * @param array $data Datos a actualizar
     * @return object Producto actualizado
     */
    public function actualizarProducto(int $id, array $data)
    {
        try {
            DB::beginTransaction();

            $producto = $this->productoRepository->getById($id);
            if (!$producto) {
                throw new \InvalidArgumentException('Producto no encontrado');
            }

            // Validar relaciones si se actualizan
            if (isset($data['idcategoria'])) {
                if (!$this->categoriaRepository->getById($data['idcategoria'])) {
                    throw new \InvalidArgumentException('Categoría no encontrada');
                }
            }

            if (isset($data['idpresentacione'])) {
                if (!$this->presentacionRepository->getById($data['idpresentacione'])) {
                    throw new \InvalidArgumentException('Presentación no encontrada');
                }
            }

            if (isset($data['idproveedore'])) {
                if (!$this->proveedorRepository->getById($data['idproveedore'])) {
                    throw new \InvalidArgumentException('Proveedor no encontrado');
                }
            }

            // Validar precios si se actualizan
            if (isset($data['precio_venta']) && isset($data['precio_compra'])) {
                if ((float)$data['precio_venta'] < (float)$data['precio_compra']) {
                    throw new \InvalidArgumentException(
                        'Precio de venta no puede ser menor que precio de compra'
                    );
                }
                $data['ganancia_unitaria'] = (float)$data['precio_venta'] - (float)$data['precio_compra'];
            }

            $productoActualizado = $this->productoRepository->update($id, $data);

            DB::commit();

            Log::info('Producto actualizado en service', [
                'id' => $id,
                'cambios' => count($data)
            ]);

            return $productoActualizado;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al actualizar producto en service', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Verificar y alertar productos con bajo stock
     * 
     * @param int $minimo Stock mínimo
     * @return array Productos con bajo stock
     */
    public function productosConBajoStock(int $minimo = 10)
    {
        try {
            $productos = $this->productoRepository->conBajoStock($minimo);

            Log::info('Verificación de bajo stock', [
                'minimo' => $minimo,
                'productos_alertados' => count($productos)
            ]);

            return $productos;
        } catch (\Exception $e) {
            Log::error('Error al verificar bajo stock', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Obtener productos próximos a vencer
     * 
     * @param int $dias Días para considerar como próximo a vencer
     * @return array Productos próximos a vencer
     */
    public function productosProximosAVencer(int $dias = 30)
    {
        try {
            $productos = $this->productoRepository->proximosAVencer($dias);

            Log::info('Verificación de productos próximos a vencer', [
                'dias' => $dias,
                'productos_encontrados' => count($productos)
            ]);

            return $productos;
        } catch (\Exception $e) {
            Log::error('Error al verificar productos próximos a vencer', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Procesar venta de producto (descuento de stock)
     * 
     * @param int $idProducto ID del producto
     * @param int $cantidad Cantidad a vender
     * @return object Producto actualizado
     */
    public function procesarVenta(int $idProducto, int $cantidad)
    {
        try {
            DB::beginTransaction();

            $producto = $this->productoRepository->getById($idProducto);
            if (!$producto) {
                throw new \InvalidArgumentException('Producto no encontrado');
            }

            // Validar stock disponible
            if ($producto->cantidad < $cantidad) {
                throw new \InvalidArgumentException(
                    'Stock insuficiente. Disponible: ' . $producto->cantidad
                );
            }

            // Descontar del stock
            $this->productoRepository->descontarStock($idProducto, $cantidad);

            DB::commit();

            Log::info('Venta procesada', [
                'producto_id' => $idProducto,
                'cantidad' => $cantidad,
                'stock_anterior' => $producto->cantidad,
                'stock_nuevo' => $producto->cantidad - $cantidad
            ]);

            return $this->productoRepository->getById($idProducto);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al procesar venta', [
                'producto_id' => $idProducto,
                'cantidad' => $cantidad,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Procesar reabastecimiento de producto
     * 
     * @param int $idProducto ID del producto
     * @param int $cantidad Cantidad a abastecer
     * @return object Producto actualizado
     */
    public function procesarReabastecimiento(int $idProducto, int $cantidad)
    {
        try {
            DB::beginTransaction();

            $producto = $this->productoRepository->getById($idProducto);
            if (!$producto) {
                throw new \InvalidArgumentException('Producto no encontrado');
            }

            // Incrementar stock
            $this->productoRepository->incrementarStock($idProducto, $cantidad);

            DB::commit();

            Log::info('Reabastecimiento procesado', [
                'producto_id' => $idProducto,
                'cantidad' => $cantidad,
                'stock_anterior' => $producto->cantidad,
                'stock_nuevo' => $producto->cantidad + $cantidad
            ]);

            return $this->productoRepository->getById($idProducto);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al procesar reabastecimiento', [
                'producto_id' => $idProducto,
                'cantidad' => $cantidad,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Obtener resumen financiero de producto
     * 
     * @param int $idProducto ID del producto
     * @return array Información financiera
     */
    public function obtenerResumenFinanciero(int $idProducto)
    {
        try {
            $producto = $this->productoRepository->getById($idProducto);
            if (!$producto) {
                throw new \InvalidArgumentException('Producto no encontrado');
            }

            // Calcular totales
            $gananciaPotencial = $producto->cantidad * $producto->ganancia_unitaria;
            $valorInventario = $producto->cantidad * $producto->precio_compra;
            $valorVenta = $producto->cantidad * $producto->precio_venta;

            return [
                'producto_id' => $producto->id,
                'nombre' => $producto->nombre,
                'cantidad' => $producto->cantidad,
                'precio_compra' => $producto->precio_compra,
                'precio_venta' => $producto->precio_venta,
                'ganancia_unitaria' => $producto->ganancia_unitaria,
                'ganancia_potencial' => $gananciaPotencial,
                'valor_inventario' => $valorInventario,
                'valor_venta' => $valorVenta
            ];
        } catch (\Exception $e) {
            Log::error('Error al obtener resumen financiero de producto', [
                'producto_id' => $idProducto,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Cambiar estado de producto
     * 
     * @param int $idProducto ID del producto
     * @param string $nuevoEstado Nuevo estado
     * @return object Producto actualizado
     */
    public function cambiarEstado(int $idProducto, string $nuevoEstado)
    {
        try {
            DB::beginTransaction();

            $producto = $this->productoRepository->getById($idProducto);
            if (!$producto) {
                throw new \InvalidArgumentException('Producto no encontrado');
            }

            if (!in_array($nuevoEstado, ['ACTIVO', 'INACTIVO', 'ELIMINADO'])) {
                throw new \InvalidArgumentException('Estado no válido');
            }

            $this->productoRepository->cambiarEstado($idProducto, $nuevoEstado);

            DB::commit();

            Log::info('Estado de producto cambiado', [
                'producto_id' => $idProducto,
                'estado_anterior' => $producto->estado,
                'estado_nuevo' => $nuevoEstado
            ]);

            return $this->productoRepository->getById($idProducto);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al cambiar estado de producto', [
                'producto_id' => $idProducto,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}
