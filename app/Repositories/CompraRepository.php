<?php

namespace App\Repositories;

use App\Models\Compra;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class CompraRepository
{
    /**
     * Obtener todas las compras
     */
    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator|Collection
    {
        $query = Compra::with(['cliente', 'producto'])->noEliminados();

        if (!empty($filters['cliente'])) {
            $query->porCliente($filters['cliente']);
        }

        if (!empty($filters['producto'])) {
            $query->porProducto($filters['producto']);
        }

        if (!empty($filters['estado'])) {
            $query->where('compr_estado', $filters['estado']);
        }

        if (!empty($filters['fecha_inicio']) && !empty($filters['fecha_fin'])) {
            $query->porFecha($filters['fecha_inicio'], $filters['fecha_fin']);
        }

        if (!empty($filters['paginate'])) {
            return $query->paginate($perPage);
        }

        return $query->get();
    }

    /**
     * Obtener compra por ID
     */
    public function getById(int $id): ?Compra
    {
        return Compra::with(['cliente', 'producto'])->findOrFail($id);
    }

    /**
     * Crear nueva compra
     */
    public function create(array $data): Compra
    {
        return Compra::create($data);
    }

    /**
     * Actualizar compra
     */
    public function update(int $id, array $data): bool
    {
        $compra = Compra::findOrFail($id);
        return $compra->update($data);
    }

    /**
     * Eliminar compra
     */
    public function delete(int $id): bool
    {
        $compra = Compra::findOrFail($id);
        $compra->compr_estado = 'ELIMINADO';
        return $compra->save();
    }

    /**
     * Obtener compras por cliente
     */
    public function getPorCliente(int $idclientes): Collection
    {
        return Compra::porCliente($idclientes)->noEliminados()->get();
    }

    /**
     * Obtener compras por producto
     */
    public function getPorProducto(int $idproductos): Collection
    {
        return Compra::porProducto($idproductos)->noEliminados()->get();
    }

    /**
     * Obtener compras en un rango de fechas
     */
    public function getPorFecha($fechaInicio, $fechaFin): Collection
    {
        return Compra::porFecha($fechaInicio, $fechaFin)->noEliminados()->get();
    }

    /**
     * Obtener compras activas
     */
    public function getActivos(): Collection
    {
        return Compra::activos()->get();
    }
}

