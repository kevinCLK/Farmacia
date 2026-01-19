<?php

namespace App\Repositories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ClienteRepository
{
    /**
     * Obtener todos los clientes
     */
    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator|Collection
    {
        $query = Cliente::noEliminados();

        if (!empty($filters['estado'])) {
            $query->where('cli_estado', $filters['estado']);
        }

        if (!empty($filters['nombre'])) {
            $query->porNombre($filters['nombre']);
        }

        if (!empty($filters['paginate'])) {
            return $query->paginate($perPage);
        }

        return $query->get();
    }

    /**
     * Obtener cliente por ID
     */
    public function getById(int $id): ?Cliente
    {
        return Cliente::findOrFail($id);
    }

    /**
     * Crear nuevo cliente
     */
    public function create(array $data): Cliente
    {
        return Cliente::create($data);
    }

    /**
     * Actualizar cliente
     */
    public function update(int $id, array $data): bool
    {
        $cliente = Cliente::findOrFail($id);
        return $cliente->update($data);
    }

    /**
     * Eliminar cliente
     */
    public function delete(int $id): bool
    {
        $cliente = Cliente::findOrFail($id);
        $cliente->cli_estado = 'ELIMINADO';
        return $cliente->save();
    }

    /**
     * Cambiar estado del cliente
     */
    public function cambiarEstado(int $id, string $estado): bool
    {
        $cliente = Cliente::findOrFail($id);
        $cliente->cli_estado = $estado;
        return $cliente->save();
    }

    /**
     * Buscar cliente por nombre
     */
    public function buscarPorNombre(string $nombre): Collection
    {
        return Cliente::porNombre($nombre)->noEliminados()->get();
    }

    /**
     * Buscar cliente por email
     */
    public function buscarPorEmail(string $email): ?Cliente
    {
        return Cliente::porEmail($email)->noEliminados()->first();
    }

    /**
     * Obtener clientes activos
     */
    public function getActivos(): Collection
    {
        return Cliente::activos()->get();
    }
}
