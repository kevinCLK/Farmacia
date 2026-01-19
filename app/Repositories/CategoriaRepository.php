<?php

namespace App\Repositories;

use App\Models\Categoria;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class CategoriaRepository
{
    /**
     * Obtener todas las categorías
     */
    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator|Collection
    {
        $query = Categoria::noEliminados();

        if (!empty($filters['nombre'])) {
            $query->porNombre($filters['nombre']);
        }

        if (!empty($filters['estado'])) {
            $query->where('ca_estado', $filters['estado']);
        }

        if (!empty($filters['paginate'])) {
            return $query->paginate($perPage);
        }

        return $query->get();
    }

    /**
     * Obtener categoría por ID
     */
    public function getById(int $id): ?Categoria
    {
        return Categoria::findOrFail($id);
    }

    /**
     * Crear nueva categoría
     */
    public function create(array $data): Categoria
    {
        return Categoria::create($data);
    }

    /**
     * Actualizar categoría
     */
    public function update(int $id, array $data): bool
    {
        $categoria = Categoria::findOrFail($id);
        return $categoria->update($data);
    }

    /**
     * Eliminar categoría
     */
    public function delete(int $id): bool
    {
        $categoria = Categoria::findOrFail($id);
        $categoria->ca_estado = 'ELIMINADO';
        return $categoria->save();
    }

    /**
     * Obtener categorías activas
     */
    public function getActivos(): Collection
    {
        return Categoria::activos()->get();
    }

    /**
     * Buscar por nombre
     */
    public function buscarPorNombre(string $nombre): Collection
    {
        return Categoria::porNombre($nombre)->get();
    }
}
