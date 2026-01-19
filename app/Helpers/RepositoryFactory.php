<?php

namespace App\Helpers;

use App\Repositories\ClienteRepository;
use App\Repositories\ProductoRepository;
use App\Repositories\CategoriaRepository;
use App\Repositories\PresentacionRepository;
use App\Repositories\LaboratorioRepository;
use App\Repositories\ProveedorRepository;
use App\Repositories\CompraRepository;

class RepositoryFactory
{
    /**
     * Obtener instancia de ClienteRepository
     */
    public static function cliente(): ClienteRepository
    {
        return app(ClienteRepository::class);
    }

    /**
     * Obtener instancia de ProductoRepository
     */
    public static function producto(): ProductoRepository
    {
        return app(ProductoRepository::class);
    }

    /**
     * Obtener instancia de CategoriaRepository
     */
    public static function categoria(): CategoriaRepository
    {
        return app(CategoriaRepository::class);
    }

    /**
     * Obtener instancia de PresentacionRepository
     */
    public static function presentacion(): PresentacionRepository
    {
        return app(PresentacionRepository::class);
    }

    /**
     * Obtener instancia de LaboratorioRepository
     */
    public static function laboratorio(): LaboratorioRepository
    {
        return app(LaboratorioRepository::class);
    }

    /**
     * Obtener instancia de ProveedorRepository
     */
    public static function proveedor(): ProveedorRepository
    {
        return app(ProveedorRepository::class);
    }

    /**
     * Obtener instancia de CompraRepository
     */
    public static function compra(): CompraRepository
    {
        return app(CompraRepository::class);
    }
}
