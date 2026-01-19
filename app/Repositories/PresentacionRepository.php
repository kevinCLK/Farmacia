<?php

namespace App\Repositories;

use App\Models\Presentacione;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PresentacionRepository
{
    /**
     * Obtener todas las presentaciones
     */
    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator|Collection
    {
        $query = Presentacione::noEliminados();

        if (!empty($filters['nombre'])) {
            $query->porNombre($filters['nombre']);
        }

        if (!empty($filters['estado'])) {
            $query->where('pre_estado', $filters['estado']);
        }

        if (!empty($filters['paginate'])) {
            return $query->paginate($perPage);
        }

        return $query->get();
    }

    /**
     * Obtener presentación por ID
     */
    public function getById(int $id): ?Presentacione
    {
        return Presentacione::findOrFail($id);
    }

    /**
     * Crear nueva presentación
     */
    public function create(array $data): Presentacione
    {
        return Presentacione::create($data);
    }

    /**
     * Actualizar presentación
     */
    public function update(int $id, array $data): bool
    {
        $presentacion = Presentacione::findOrFail($id);
        return $presentacion->update($data);
    }

    /**
     * Eliminar presentación
     */
    public function delete(int $id): bool
    {
        $presentacion = Presentacione::findOrFail($id);
        $presentacion->pre_estado = 'ELIMINADO';
        return $presentacion->save();
    }

    /**
     * Obtener presentaciones activas
     */
    public function getActivos(): Collection
    {
        return Presentacione::activos()->get();
    }

    /**
     * Buscar por nombre
     */
    public function buscarPorNombre(string $nombre): Collection
    {
        return Presentacione::porNombre($nombre)->get();
    }
}
