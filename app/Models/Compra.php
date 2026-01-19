<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Compra extends Model
{
    use HasFactory;

    protected $table = 'compras';

    protected $fillable = [
        'co_cantidad',
        'co_precio_total',
        'fecha_hora',
        'idcliente',
        'idproductos',
        'idcategoria',
        'idpresentacione',
        'idproveedore',
    ];

    protected $casts = [
        'co_cantidad' => 'integer',
        'co_precio_total' => 'decimal:2',
        'fecha_hora' => 'datetime',
    ];

    protected $dates = [
        'fecha_hora',
    ];

    // ========== RELACIONES ==========

    /**
     * Relación con Cliente
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'idcliente');
    }

    /**
     * Relación con Producto
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'idproductos');
    }

    // ========== SCOPES ==========

    /**
     * Scope para obtener solo compras activas
     */
    public function scopeActivos($query)
    {
        return $query->where('compr_estado', 'ACTIVO');
    }

    /**
     * Scope para obtener compras no eliminadas
     */
    public function scopeNoEliminados($query)
    {
        return $query->where('compr_estado', '!=', 'ELIMINADO');
    }

    /**
     * Scope para filtrar por cliente
     */
    public function scopePorCliente($query, $idclientes)
    {
        return $query->where('idclientes', $idclientes);
    }

    /**
     * Scope para filtrar por producto
     */
    public function scopePorProducto($query, $idproductos)
    {
        return $query->where('idproductos', $idproductos);
    }

    /**
     * Scope para filtrar por rango de fechas
     */
    public function scopePorFecha($query, $fechaInicio, $fechaFin)
    {
        return $query->whereBetween('compr_fecha_reg', [$fechaInicio, $fechaFin]);
    }

    // ========== MÉTODOS ÚTILES ==========

    /**
     * Obtener ganancia por compra
     */
    public function getGananciaAttribute(): float
    {
        $precioVenta = $this->producto->prod_precio_venta ?? 0;
        $cantidad = $this->co_cantidad ?? 0;
        $precioUnitario = $this->co_precio_total ?? 0;
        return ($precioVenta - floatval($precioUnitario)) * $cantidad;
    }
}
