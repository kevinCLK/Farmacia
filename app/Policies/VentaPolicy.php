<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Compra;

class VentaPolicy
{
    /**
     * Determina si el usuario puede ver todas las ventas
     */
    public function viewAny(User $user): bool
    {
        return $user !== null;
    }

    /**
     * Determina si el usuario puede ver una venta específica
     */
    public function view(User $user, Compra $venta): bool
    {
        return $user !== null && ($user->is_admin || $user->role === 'vendedor');
    }

    /**
     * Determina si el usuario puede crear venta
     */
    public function create(User $user): bool
    {
        // Solo vendedores, gerentes y admin pueden crear ventas
        return $user->is_admin || $user->hasPermission('ventas.crear');
    }

    /**
     * Determina si el usuario puede editar venta
     */
    public function update(User $user, Compra $venta): bool
    {
        // Solo admin puede editar ventas (política restrictiva)
        return $user->is_admin;
    }

    /**
     * Determina si el usuario puede anular venta
     */
    public function delete(User $user, Compra $venta): bool
    {
        // Admin y gerente pueden anular
        return $user->is_admin || ($user->role === 'gerente' && $user->hasPermission('ventas.anular'));
    }

    /**
     * Determina si el usuario puede ver reportes de ventas
     */
    public function viewReport(User $user): bool
    {
        // Gerentes y admin ven reportes
        return $user->is_admin || $user->role === 'gerente';
    }

    /**
     * Determina si el usuario puede procesar devoluciones
     */
    public function processRefund(User $user, Compra $venta): bool
    {
        // Solo admin y gerentes autorizados
        return $user->is_admin || ($user->role === 'gerente' && $user->hasPermission('ventas.devolucion'));
    }

    /**
     * Determina si el usuario puede ver datos financieros de venta
     */
    public function viewFinancial(User $user, Compra $venta): bool
    {
        return $user->is_admin || $user->role === 'gerente';
    }
}
