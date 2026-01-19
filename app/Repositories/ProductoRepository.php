<?php

namespace App\Repositories;

use App\Models\Producto;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

class ProductoRepository
{
    /**
     * Obtener todos los productos con filtros opcionales
     */
    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator|Collection
    {
        $query = Producto::with(['categoria', 'presentacion', 'proveedor.laboratorio'])
            ->noEliminados();

        // Aplicar filtros
        if (!empty($filters['estado'])) {
            $query->where('prod_estado', $filters['estado']);
        }

        if (!empty($filters['categoria'])) {
            $query->where('idcategoria', $filters['categoria']);
        }

        if (!empty($filters['proveedor'])) {
            $query->where('idproveedore', $filters['proveedor']);
        }

        if (!empty($filters['nombre'])) {
            $query->porNombre($filters['nombre']);
        }

        if (!empty($filters['con_stock'])) {
            $query->conStock();
        }

        // Retornar paginado si se especifica
        if (!empty($filters['paginate'])) {
            return $query->paginate($perPage);
        }

        return $query->get();
    }

    /**
     * Obtener producto por ID
     */
    public function getById(int $id): ?Producto
    {
        return Producto::with(['categoria', 'presentacion', 'proveedor.laboratorio'])
            ->findOrFail($id);
    }

    /**
     * Crear nuevo producto
     */
    public function create(array $data): Producto
    {
        return Producto::create($data);
    }

    /**
     * Actualizar producto
     */
    public function update(int $id, array $data): bool
    {
        $producto = Producto::findOrFail($id);
        return $producto->update($data);
    }

    /**
     * Eliminar (soft delete) un producto
     */
    public function delete(int $id): bool
    {
        $producto = Producto::findOrFail($id);
        $producto->prod_estado = 'ELIMINADO';
        return $producto->save();
    }

    /**
     * Cambiar estado del producto
     */
    public function cambiarEstado(int $id, string $estado): bool
    {
        $producto = Producto::findOrFail($id);
        $producto->prod_estado = $estado;
        return $producto->save();
    }

    /**
     * Buscar producto por nombre
     */
    public function buscarPorNombre(string $nombre): Collection
    {
        return Producto::porNombre($nombre)
            ->noEliminados()
            ->get();
    }

    /**
     * Obtener productos con bajo stock
     */
    public function conBajoStock(int $minimo = 10): Collection
    {
        return Producto::where('prod_cantidad', '<', $minimo)
            ->noEliminados()
            ->get();
    }

    /**
     * Obtener productos próximos a vencer
     */
    public function proximosAVencer(int $dias = 30): Collection
    {
        return Producto::whereDate('prod_fecha_vencimiento', '<=', now()->addDays($dias))
            ->whereDate('prod_fecha_vencimiento', '>=', now())
            ->noEliminados()
            ->get();
    }

    /**
     * Obtener productos por categoría
     */
    public function getPorCategoria(int $idcategoria): Collection
    {
        return Producto::porCategoria($idcategoria)
            ->noEliminados()
            ->get();
    }

    /**
     * Obtener productos por proveedor
     */
    public function getPorProveedor(int $idproveedore): Collection
    {
        return Producto::porProveedor($idproveedore)
            ->noEliminados()
            ->get();
    }

    /**
     * Verificar si existe producto con ese nombre
     */
    public function existePorNombre(string $nombre, ?int $exceptId = null): bool
    {
        $query = Producto::where('prod_nombre', $nombre)->noEliminados();

        if ($exceptId) {
            $query->where('id', '!=', $exceptId);
        }

        return $query->exists();
    }

    /**
     * Descontar stock de un producto (para ventas)
     */
    public function descontarStock(int $id, int $cantidad): bool
    {
        $producto = $this->getById($id);

        if ($producto->prod_cantidad < $cantidad) {
            return false; // No hay suficiente stock
        }

        $producto->prod_cantidad -= $cantidad;
        return $producto->save();
    }

    /**
     * Incrementar stock de un producto
     */
    public function incrementarStock(int $id, int $cantidad): bool
    {
        $producto = $this->getById($id);
        $producto->prod_cantidad += $cantidad;
        return $producto->save();
    }
}
