<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Producto;

class ProductoPolicy
{
    /**
     * Determina si el usuario puede ver todos los productos
     *
     * @param User $user
     * @return bool
     */
    public function viewAny(User $user): bool
    {
        // Cualquier usuario autenticado puede ver productos
        return $user !== null;
    }

    /**
     * Determina si el usuario puede ver un producto específico
     *
     * @param User $user
     * @param Producto $producto
     * @return bool
     */
    public function view(User $user, Producto $producto): bool
    {
        // Cualquier usuario autenticado puede ver productos activos
        return $user !== null && ($user->is_admin || $producto->estado === 'ACTIVO');
    }

    /**
     * Determina si el usuario puede crear un producto
     *
     * @param User $user
     * @return bool
     */
    public function create(User $user): bool
    {
        // Solo administradores pueden crear productos
        return $user->is_admin || $user->hasPermission('productos.crear');
    }

    /**
     * Determina si el usuario puede editar un producto
     *
     * @param User $user
     * @param Producto $producto
     * @return bool
     */
    public function update(User $user, Producto $producto): bool
    {
        // Administrador siempre puede editar
        if ($user->is_admin) {
            return true;
        }

        // Usuario que creó el producto puede editarlo
        if ($user->hasPermission('productos.editar')) {
            return true;
        }

        return false;
    }

    /**
     * Determina si el usuario puede eliminar un producto
     *
     * @param User $user
     * @param Producto $producto
     * @return bool
     */
    public function delete(User $user, Producto $producto): bool
    {
        // Solo administrador puede eliminar productos
        return $user->is_admin || $user->hasPermission('productos.eliminar');
    }

    /**
     * Determina si el usuario puede restaurar un producto eliminado
     *
     * @param User $user
     * @param Producto $producto
     * @return bool
     */
    public function restore(User $user, Producto $producto): bool
    {
        // Solo administrador puede restaurar
        return $user->is_admin || $user->hasPermission('productos.restaurar');
    }

    /**
     * Determina si el usuario puede ver información financiera del producto
     *
     * @param User $user
     * @param Producto $producto
     * @return bool
     */
    public function viewFinancial(User $user, Producto $producto): bool
    {
        // Solo administrador y gerentes pueden ver datos financieros
        return $user->is_admin || $user->role === 'gerente';
    }

    /**
     * Determina si el usuario puede gestionar stock
     *
     * @param User $user
     * @param Producto $producto
     * @return bool
     */
    public function manageStock(User $user, Producto $producto): bool
    {
        // Administrador y almacenero pueden gestionar stock
        return $user->is_admin || $user->hasPermission('stock.gestionar');
    }
}
