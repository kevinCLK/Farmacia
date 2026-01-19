<?php

namespace App\Repositories;

use App\Models\Proveedore;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ProveedorRepository
{
    /**
     * Obtener todos los proveedores
     */
    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator|Collection
    {
        $query = Proveedore::with('laboratorio')->noEliminados();

        if (!empty($filters['nombre'])) {
            $query->porNombre($filters['nombre']);
        }

        if (!empty($filters['laboratorio'])) {
            $query->porLaboratorio($filters['laboratorio']);
        }

        if (!empty($filters['estado'])) {
            $query->where('pro_estado', $filters['estado']);
        }

        if (!empty($filters['paginate'])) {
            return $query->paginate($perPage);
        }

        return $query->get();
    }

    /**
     * Obtener proveedor por ID
     */
    public function getById(int $id): ?Proveedore
    {
        return Proveedore::with(['laboratorio', 'productos'])->findOrFail($id);
    }

    /**
     * Crear nuevo proveedor
     */
    public function create(array $data): Proveedore
    {
        return Proveedore::create($data);
    }

    /**
     * Actualizar proveedor
     */
    public function update(int $id, array $data): bool
    {
        $proveedor = Proveedore::findOrFail($id);
        return $proveedor->update($data);
    }

    /**
     * Eliminar proveedor
     */
    public function delete(int $id): bool
    {
        $proveedor = Proveedore::findOrFail($id);
        $proveedor->pro_estado = 'ELIMINADO';
        return $proveedor->save();
    }

    /**
     * Obtener proveedores activos
     */
    public function getActivos(): Collection
    {
        return Proveedore::activos()->get();
    }

    /**
     * Buscar por nombre
     */
    public function buscarPorNombre(string $nombre): Collection
    {
        return Proveedore::porNombre($nombre)->get();
    }

    /**
     * Obtener proveedores por laboratorio
     */
    public function getPorLaboratorio(int $laboratorios_id): Collection
    {
        return Proveedore::porLaboratorio($laboratorios_id)->get();
    }
}
