<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Proveedore;

class ProveedorPolicy
{
    /**
     * Determina si el usuario puede ver todos los proveedores
     */
    public function viewAny(User $user): bool
    {
        return $user !== null;
    }

    /**
     * Determina si el usuario puede ver proveedor específico
     */
    public function view(User $user, Proveedore $proveedor): bool
    {
        return $user !== null && ($user->is_admin || $proveedor->estado === 'ACTIVO');
    }

    /**
     * Determina si el usuario puede crear proveedor
     */
    public function create(User $user): bool
    {
        return $user->is_admin || $user->hasPermission('proveedores.crear');
    }

    /**
     * Determina si el usuario puede editar proveedor
     */
    public function update(User $user, Proveedore $proveedor): bool
    {
        return $user->is_admin || $user->hasPermission('proveedores.editar');
    }

    /**
     * Determina si el usuario puede eliminar proveedor
     */
    public function delete(User $user, Proveedore $proveedor): bool
    {
        return $user->is_admin || $user->hasPermission('proveedores.eliminar');
    }

    /**
     * Determina si el usuario puede restaurar proveedor
     */
    public function restore(User $user, Proveedore $proveedor): bool
    {
        return $user->is_admin;
    }

    /**
     * Determina si el usuario puede ver desempeño del proveedor
     */
    public function viewPerformance(User $user, Proveedore $proveedor): bool
    {
        // Gerentes y admin pueden ver desempeño
        return $user->is_admin || $user->role === 'gerente';
    }

    /**
     * Determina si el usuario puede gestionar pedidos al proveedor
     */
    public function managePedidos(User $user, Proveedore $proveedor): bool
    {
        return $user->is_admin || $user->hasPermission('proveedores.gestionar-pedidos');
    }
}
