<?php

namespace App\Repositories;

use App\Models\Laboratorio;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class LaboratorioRepository
{
    /**
     * Obtener todos los laboratorios
     */
    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator|Collection
    {
        $query = Laboratorio::noEliminados();

        if (!empty($filters['nombre'])) {
            $query->porNombre($filters['nombre']);
        }

        if (!empty($filters['estado'])) {
            $query->where('la_estado', $filters['estado']);
        }

        if (!empty($filters['paginate'])) {
            return $query->paginate($perPage);
        }

        return $query->get();
    }

    /**
     * Obtener laboratorio por ID
     */
    public function getById(int $id): ?Laboratorio
    {
        return Laboratorio::with('proveedores')->findOrFail($id);
    }

    /**
     * Crear nuevo laboratorio
     */
    public function create(array $data): Laboratorio
    {
        return Laboratorio::create($data);
    }

    /**
     * Actualizar laboratorio
     */
    public function update(int $id, array $data): bool
    {
        $laboratorio = Laboratorio::findOrFail($id);
        return $laboratorio->update($data);
    }

    /**
     * Eliminar laboratorio
     */
    public function delete(int $id): bool
    {
        $laboratorio = Laboratorio::findOrFail($id);
        $laboratorio->la_estado = 'ELIMINADO';
        return $laboratorio->save();
    }

    /**
     * Obtener laboratorios activos
     */
    public function getActivos(): Collection
    {
        return Laboratorio::activos()->get();
    }

    /**
     * Buscar por nombre
     */
    public function buscarPorNombre(string $nombre): Collection
    {
        return Laboratorio::porNombre($nombre)->get();
    }
}
