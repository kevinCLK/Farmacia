<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Cliente;

class ClientePolicy
{
    /**
     * Determina si el usuario puede ver todos los clientes
     */
    public function viewAny(User $user): bool
    {
        return $user !== null;
    }

    /**
     * Determina si el usuario puede ver un cliente específico
     */
    public function view(User $user, Cliente $cliente): bool
    {
        return $user !== null && ($user->is_admin || $cliente->estado === 'ACTIVO');
    }

    /**
     * Determina si el usuario puede crear cliente
     */
    public function create(User $user): bool
    {
        return $user->is_admin || $user->hasPermission('clientes.crear');
    }

    /**
     * Determina si el usuario puede editar cliente
     */
    public function update(User $user, Cliente $cliente): bool
    {
        return $user->is_admin || $user->hasPermission('clientes.editar');
    }

    /**
     * Determina si el usuario puede eliminar cliente
     */
    public function delete(User $user, Cliente $cliente): bool
    {
        return $user->is_admin || $user->hasPermission('clientes.eliminar');
    }

    /**
     * Determina si el usuario puede restaurar cliente eliminado
     */
    public function restore(User $user, Cliente $cliente): bool
    {
        return $user->is_admin || $user->hasPermission('clientes.restaurar');
    }

    /**
     * Determina si el usuario puede ver historial de compras del cliente
     */
    public function viewHistory(User $user, Cliente $cliente): bool
    {
        // Vendedor, gerente o admin pueden ver historial
        return $user->is_admin || $user->hasPermission('clientes.ver-historial');
    }

    /**
     * Determina si el usuario puede segmentar clientes
     */
    public function segment(User $user): bool
    {
        // Solo gerentes y admin pueden hacer análisis de segmentación
        return $user->is_admin || $user->role === 'gerente';
    }
}
