<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Proveedore extends Model
{
    use HasFactory;

    protected $table = 'proveedores';

    protected $fillable = [
        'pro_nombre',
        'pro_email',
        'pro_telefono',
        'pro_direccion',
        'pro_estado',
        'pro_fecha_reg',
        'laboratorios_id',
    ];

    protected $casts = [
        'pro_fecha_reg' => 'date',
    ];

    protected $dates = [
        'pro_fecha_reg',
    ];

    // ========== RELACIONES ==========

    /**
     * Relación con Laboratorio
     */
    public function laboratorio(): BelongsTo
    {
        return $this->belongsTo(Laboratorio::class, 'laboratorios_id');
    }

    /**
     * Relación con Producto
     */
    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'idproveedore');
    }

    // ========== SCOPES ==========

    /**
     * Scope para obtener solo proveedores activos
     */
    public function scopeActivos($query)
    {
        return $query->where('pro_estado', 'ACTIVO');
    }

    /**
     * Scope para obtener proveedores no eliminados
     */
    public function scopeNoEliminados($query)
    {
        return $query->where('pro_estado', '!=', 'ELIMINADO');
    }

    /**
     * Scope para buscar por nombre
     */
    public function scopePorNombre($query, $nombre)
    {
        return $query->where('pro_nombre', 'like', "%{$nombre}%");
    }

    /**
     * Scope para filtrar por laboratorio
     */
    public function scopePorLaboratorio($query, $laboratorios_id)
    {
        return $query->where('laboratorios_id', $laboratorios_id);
    }

    // ========== MUTATORS ==========

    /**
     * Convertir nombre a mayúsculas automáticamente
     */
    public function setProNombreAttribute($value): void
    {
        $this->attributes['pro_nombre'] = mb_strtoupper($value ?? '', 'utf-8');
    }

    // ========== MÉTODOS ÚTILES ==========

    /**
     * Obtener cantidad de productos suministrados
     */
    public function getTotalProductosAttribute(): int
    {
        return $this->productos()->count();
    }
}
