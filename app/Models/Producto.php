<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;


class Producto extends Model
{
    use HasFactory;

    protected $table = 'productos';

    protected $fillable = [
        'prod_nombre',
        'prod_cantidad',
        'prod_precio_compra',
        'prod_precio_venta',
        'prod_estado',
        'prod_fecha_reg',
        'prod_fecha_vencimiento',
        'idcategoria',
        'idpresentacione',
        'idproveedore',
    ];

    protected $casts = [
        'prod_cantidad' => 'integer',
        'prod_precio_compra' => 'decimal:2',
        'prod_precio_venta' => 'decimal:2',
        'prod_fecha_reg' => 'date',
        'prod_fecha_vencimiento' => 'date',
    ];

    protected $dates = [
        'prod_fecha_reg',
        'prod_fecha_vencimiento',
    ];

    // ========== RELACIONES ==========

    /**
     * Relación con Categoria
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'idcategoria');
    }

    /**
     * Relación con Presentacione
     */
    public function presentacion(): BelongsTo
    {
        return $this->belongsTo(Presentacione::class, 'idpresentacione');
    }

    /**
     * Relación con Proveedore
     */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedore::class, 'idproveedore');
    }

    /**
     * Relación con Compra
     */
    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class, 'idproductos');
    }

    // ========== SCOPES ==========

    /**
     * Scope para obtener solo productos activos
     */
    public function scopeActivos($query)
    {
        return $query->where('prod_estado', 'ACTIVO');
    }

    /**
     * Scope para obtener productos no eliminados
     */
    public function scopeNoEliminados($query)
    {
        return $query->where('prod_estado', '!=', 'ELIMINADO');
    }

    /**
     * Scope para obtener productos con stock disponible
     */
    public function scopeConStock($query)
    {
        return $query->where('prod_cantidad', '>', 0);
    }

    /**
     * Scope para buscar por nombre
     */
    public function scopePorNombre($query, $nombre)
    {
        return $query->where('prod_nombre', 'like', "%{$nombre}%");
    }

    /**
     * Scope para filtrar por categoría
     */
    public function scopePorCategoria($query, $idcategoria)
    {
        return $query->where('idcategoria', $idcategoria);
    }

    /**
     * Scope para filtrar por proveedor
     */
    public function scopePorProveedor($query, $idproveedore)
    {
        return $query->where('idproveedore', $idproveedore);
    }

    // ========== ACCESSORS Y MUTATORS ==========

    /**
     * Obtener nombre completo del producto con categoría
     */
    public function getNombreCompletoAttribute(): string
    {
        return "{$this->prod_nombre} - {$this->categoria?->ca_nombre}";
    }

    /**
     * Convertir nombre a mayúsculas automáticamente
     */
    public function setProdNombreAttribute($value): void
    {
        $this->attributes['prod_nombre'] = mb_strtoupper($value ?? '', 'utf-8');
    }

    // ========== MÉTODOS ÚTILES ==========

    /**
     * Obtener ganancia por producto
     */
    public function getGananciaPorUnidadAttribute(): float
    {
        return floatval($this->prod_precio_venta) - floatval($this->prod_precio_compra);
    }

    /**
     * Obtener ganancia total en stock
     */
    public function getGananciatotalAttribute(): float
    {
        return $this->ganancia_por_unidad * $this->prod_cantidad;
    }

    /**
     * Verificar si está próximo a vencer
     */
    public function proximoAVencer($dias = 30): bool
    {
        return $this->prod_fecha_vencimiento->diffInDays(now()) <= $dias;
    }
}
